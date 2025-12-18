import mysql.connector
import requests
from bs4 import BeautifulSoup
import sys
import re
from datetime import datetime

DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'scouting_department'
}

HEADERS = {
    'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36',
    'Accept-Language': 'en-US,en;q=0.9',
}

FOOT_TRANSLATION = {
    "Right": "Права",
    "Left": "Ліва",
    "Both": "Права"
}

POSITION_MAP = {
    "Goalkeeper": 1, 
    "Centre-Back": 2, "Defender": 2, 
    "Left-Back": 3, 
    "Right-Back": 4, 
    "Defensive Midfield": 5, 
    "Central Midfield": 6, "Midfield": 6, 
    "Attacking Midfield": 7, 
    "Left Winger": 10, 
    "Right Winger": 11, 
    "Centre-Forward": 12, "Striker": 12, "Attack": 12 
}

def clean_height(height_str):
    if not height_str: return None
    clean = re.sub(r'[^\d,.]', '', height_str).replace(',', '.')
    try:
        val = float(clean)
        return int(val * 100) if val < 3 else int(val)
    except: return None

def clean_date(date_str):
    if not date_str or "-" in date_str: return None
    date_str = re.sub(r'\s*\(\d+\)', '', date_str).strip()
    formats = ['%b %d, %Y', '%d/%m/%Y', '%Y-%m-%d', '%d. %b %Y']
    for fmt in formats:
        try: return datetime.strptime(date_str, fmt).strftime('%Y-%m-%d')
        except: continue
    return None

def determine_position(soup):
    full_text = soup.get_text(" ", strip=True)
    match = re.search(r'Position:\s*([A-Za-z\s-]+)', full_text, re.IGNORECASE)
    if match:
        pos_text = match.group(1).strip()
        for k, v in POSITION_MAP.items():
            if k.lower() in pos_text.lower(): return v
    
    sorted_keys = sorted(POSITION_MAP.keys(), key=len, reverse=True)
    for k in sorted_keys:
        if k in full_text: return POSITION_MAP[k]
    return None

def get_or_create_club(cursor, club_name, club_logo):
    if not club_name: return None
    
    cursor.execute("SELECT club_id FROM clubs WHERE club_name = %s", (club_name,))
    result = cursor.fetchone()
    
    if result:
        return result[0]
    else:
        if not club_logo: club_logo = "default_club.png"
        try:
            sql = """
                INSERT INTO clubs (club_name, club_logo, club_country, club_league, club_contacts) 
                VALUES (%s, %s, 'Unknown', 'Unknown', '')
            """
            cursor.execute(sql, (club_name, club_logo))
            return cursor.lastrowid
        except mysql.connector.Error as err:
            return None

def scrape_profile(url):
    url = url.replace("transfermarkt.world", "transfermarkt.com").replace("transfermarkt.ua", "transfermarkt.com")
    
    try:
        response = requests.get(url, headers=HEADERS, timeout=15)
        if response.status_code != 200: return None
        soup = BeautifulSoup(response.content, 'html.parser')
        
        data = {
            'foot': None, 'height': None, 'nationality': None, 
            'birth_date': None, 'position_id': None,
            'club_name': None, 'club_logo': None
        }
        
        full_page_text = soup.get_text(" | ", strip=True)

        header = soup.select_one('h1.data-header__headline-wrapper')
        if header:
            full_text = header.get_text(" ", strip=True)
            clean_name = re.sub(r'^#\d+\s+', '', full_text).strip()
            strong = header.select_one('strong')
            if strong:
                data['surname'] = strong.get_text(strip=True)
                data['name'] = clean_name.replace(data['surname'], '').strip()
            else:
                parts = clean_name.split()
                data['surname'] = parts[-1] if parts else ""
                data['name'] = " ".join(parts[:-1]) if len(parts) > 1 else ""

        img = soup.select_one('#foto_spieler') or soup.select_one('.data-header__profile-image')
        if img: data['photo'] = img.get('src') or img.get('data-src')

        club_tag = soup.select_one('span[itemprop="affiliation"] a')
        if club_tag:
            data['club_name'] = club_tag.get('title') or club_tag.get_text(strip=True)
            club_img = club_tag.find('img')
            if club_img:
                data['club_logo'] = club_img.get('src') or club_img.get('data-src')
                if data['club_logo']: 
                    data['club_logo'] = data['club_logo'].split('?')[0]
        
        if not data['club_name']:
            club_match = re.search(r'Current club:.*?\|\s*([^\|]+)', full_page_text, re.IGNORECASE)
            if club_match:
                possible_club = club_match.group(1).strip()
                if len(possible_club) > 2 and "Date" not in possible_club:
                    data['club_name'] = possible_club

        foot_match = re.search(r'Foot:.*?\|\s*(Right|Left|Both)', full_page_text, re.IGNORECASE)
        if not foot_match:
             foot_match = re.search(r'Foot:\s*(Right|Left|Both)', full_page_text, re.IGNORECASE)
        
        if foot_match:
            english_foot = foot_match.group(1).capitalize()
            data['foot'] = FOOT_TRANSLATION.get(english_foot) 

        h_match = re.search(r'Height:.*?\|\s*([\d,.]+\s*m)', full_page_text, re.IGNORECASE)
        if h_match: data['height'] = clean_height(h_match.group(1))
        else:
            h_tag = soup.select_one('span[itemprop="height"]')
            if h_tag: data['height'] = clean_height(h_tag.get_text(strip=True))

        dob_match = re.search(r'Date of birth:.*?\|\s*([A-MMM d, Y]+)', full_page_text, re.IGNORECASE)
        if dob_match: data['birth_date'] = clean_date(dob_match.group(1))
        else:
            dob_tag = soup.select_one('span[itemprop="birthDate"]')
            if dob_tag: data['birth_date'] = clean_date(dob_tag.get_text(strip=True))

        nat_tag = soup.select_one('span[itemprop="nationality"]')
        if nat_tag: data['nationality'] = nat_tag.get_text(strip=True)
        else:
            nat_match = re.search(r'Citizenship:.*?\|\s*([A-Za-z\s]+)', full_page_text, re.IGNORECASE)
            if nat_match: data['nationality'] = nat_match.group(1).strip()

        data['position_id'] = determine_position(soup)
        
        return data

    except Exception:
        return None

def add_player(url):
    conn = None
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        
        cursor.execute("SELECT player_id FROM players WHERE transfermarkt = %s", (url,))
        if cursor.fetchone():
            print(f"Duplicate: Гравець вже існує") 
            sys.exit(0)

        data = scrape_profile(url)
        if not data: sys.exit(1)

        club_id = get_or_create_club(cursor, data.get('club_name'), data.get('club_logo'))
        
        sql_player = """
            INSERT INTO players (
                player_name, player_surname, player_photo, height, foot, 
                birth_date, nationality, position_id, club_id, transfermarkt
            )
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        """
        vals_player = (
            data.get('name'), data.get('surname'), data.get('photo'), data.get('height'), 
            data.get('foot'), data.get('birth_date'), data.get('nationality'), 
            data.get('position_id'), 
            club_id, 
            url
        )
        
        cursor.execute(sql_player, vals_player)
        new_player_id = cursor.lastrowid
        conn.commit()
        
        print(f"Success: {data.get('name')} {data.get('surname')} успішно доданий")
        sys.exit(0)

    except mysql.connector.Error as err:
        print(f"SQL Error: {err}")
        sys.exit(1)
    except Exception as e:
        print(f"General Error: {e}")
        sys.exit(1)
    finally:
        if conn and conn.is_connected(): conn.close()

if __name__ == "__main__":
    if sys.platform == 'win32':
        sys.stdout.reconfigure(encoding='utf-8')
        sys.stderr.reconfigure(encoding='utf-8')

    if len(sys.argv) > 1:
        add_player(sys.argv[1])
    else:
        link = input("Введіть URL: ")
        if link: add_player(link)