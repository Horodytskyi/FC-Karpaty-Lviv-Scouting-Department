import mysql.connector
import requests
from bs4 import BeautifulSoup
import time
import random
from datetime import datetime

DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'scouting_department'
}

SEASON_LABEL = "25/26"
URL_SEASON_ID = "2025"

USER_AGENTS = [
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:121.0) Gecko/20100101 Firefox/121.0',
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36'
]

def get_random_header():
    return {
        'User-Agent': random.choice(USER_AGENTS),
        'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        'Accept-Language': 'en-US,en;q=0.5',
        'Referer': 'https://www.transfermarkt.com/'
    }

def connect_db():
    return mysql.connector.connect(**DB_CONFIG)

def normalize_url(url):
    if not url: return None
    return url.replace("transfermarkt.world", "transfermarkt.com").replace("transfermarkt.ua", "transfermarkt.com")

def clean_number(value_str):
    if not value_str or value_str == '-': return 0
    clean = ''.join(filter(str.isdigit, value_str))
    return int(clean) if clean else 0

def clean_market_value(value_str):
    if not value_str or "-" in value_str: return 0.0
    clean_str = value_str.replace('€', '').replace(' ', '')
    multiplier = 1
    if 'm' in clean_str:
        multiplier = 1000000
        clean_str = clean_str.replace('m', '')
    elif 'k' in clean_str or 'Th.' in clean_str:
        multiplier = 1000
        clean_str = clean_str.replace('k', '').replace('Th.', '')
    try:
        return float(clean_str) * multiplier
    except ValueError:
        return 0.0

def clean_date(date_str):
    if not date_str or "-" in date_str or "?" in date_str: return None
    date_str = date_str.split('(')[0].strip()
    formats = ['%d/%m/%Y', '%b %d, %Y', '%d, %Y', '%Y-%m-%d', '%d.%m.%Y']
    for fmt in formats:
        try:
            return datetime.strptime(date_str, fmt).strftime('%Y-%m-%d')
        except ValueError:
            continue
    return None

def get_soup(url, session):
    try:
        response = session.get(url, headers=get_random_header(), timeout=15)
        if response.status_code == 200:
            return BeautifulSoup(response.content, 'html.parser')
    except Exception:
        pass
    return None

def process_main_profile(soup, player_id, cursor, conn):
    market_value_text = None
    mv_box = soup.select_one('.data-header__market-value-wrapper') 
    if mv_box: 
        market_value_text = mv_box.get_text(strip=True).split('Last')[0]
    
    if not market_value_text:
        mv_box_alt = soup.select_one('.tm-player-market-value-development__current-value')
        if mv_box_alt: 
            market_value_text = mv_box_alt.get_text(strip=True)
    
    contract_date_text = None
    agency_name = None
    
    info_labels = soup.select('span.info-table__content--regular')
    for label in info_labels:
        text = label.get_text(strip=True)
        if "Contract expires" in text or "Current contract" in text:
            val = label.find_next_sibling('span', class_='info-table__content--bold')
            if val: contract_date_text = val.get_text(strip=True)        
        if "Player agent" in text or "Agency" in text:
            val = label.find_next_sibling('span', class_='info-table__content--bold')
            if val: agency_name = val.get_text(strip=True)

    market_val = clean_market_value(market_value_text)
    contract_date = clean_date(contract_date_text)
    
    if agency_name and any(x in agency_name.lower() for x in ['no agent', 'relatives', 'family']):
        agency_name = None

    sql = """
    INSERT INTO financial_data (player_id, market_value, contract_expires, player_agency)
    VALUES (%s, %s, %s, %s)
    ON DUPLICATE KEY UPDATE
    market_value = VALUES(market_value),
    contract_expires = VALUES(contract_expires),
    player_agency = VALUES(player_agency)
    """
    cursor.execute(sql, (player_id, market_val, contract_date, agency_name))
    conn.commit()

def process_stats(profile_url, session, player_id, cursor, conn):
    stats_url = profile_url.replace("/profil/", "/leistungsdaten/") + f"/plus/0?saison={URL_SEASON_ID}"
    soup = get_soup(stats_url, session)
    if not soup: return

    table = soup.select_one('table.items')
    footer = table.select_one('tfoot') if table else None
    
    if not footer: return

    cells = footer.select('td')
    minutes = clean_number(cells[-1].get_text()) if cells else 0
    matches = clean_number(cells[2].get_text()) if len(cells) >= 3 else 0
    goals = clean_number(cells[3].get_text()) if len(cells) >= 4 else 0
    assists = clean_number(cells[4].get_text()) if len(cells) >= 5 else 0

    sql = """
    INSERT INTO player_statistics (player_id, season, matches_played, minutes_played, goals, assists)
    VALUES (%s, %s, %s, %s, %s, %s)
    ON DUPLICATE KEY UPDATE
    matches_played = VALUES(matches_played),
    minutes_played = VALUES(minutes_played),
    goals = VALUES(goals),
    assists = VALUES(assists)
    """
    cursor.execute(sql, (player_id, SEASON_LABEL, matches, minutes, goals, assists))
    conn.commit()

def process_injuries(profile_url, session, player_id, cursor, conn):
    injury_url = profile_url.replace("/profil/", "/verletzungen/")
    soup = get_soup(injury_url, session)
    if not soup: return

    table = soup.select_one('table.items')
    if not table: return

    tbody = table.select_one('tbody')
    rows = tbody.select('tr') if tbody else []
    
    for row in rows:
        cells = row.select('td')
        if len(cells) < 4: continue
        
        injury_type = cells[1].get_text(strip=True)
        start_date = clean_date(cells[2].get_text(strip=True))
        end_date = clean_date(cells[3].get_text(strip=True))

        if not start_date: continue

        sql = """
        INSERT IGNORE INTO injury_data (player_id, injury_type, injury_date, return_date)
        VALUES (%s, %s, %s, %s)
        """
        cursor.execute(sql, (player_id, injury_type, start_date, end_date))
    
    conn.commit()

def main():
    conn = connect_db()
    cursor = conn.cursor(dictionary=True)
    
    cursor.execute("SELECT player_id, transfermarkt FROM players WHERE transfermarkt IS NOT NULL AND transfermarkt != ''")
    players = cursor.fetchall()
    
    for player in players:
        url = normalize_url(player['transfermarkt'])
        p_id = player['player_id']
        
        session = requests.Session()
        
        soup_main = get_soup(url, session)
        if soup_main:
            process_main_profile(soup_main, p_id, cursor, conn)
            time.sleep(random.uniform(1, 2))
            process_stats(url, session, p_id, cursor, conn)
            time.sleep(random.uniform(1, 2))
            process_injuries(url, session, p_id, cursor, conn)
        
        time.sleep(random.uniform(3, 7))

    cursor.close()
    conn.close()

if __name__ == "__main__":
    main()