# check_db.py - run this once:  python check_db.py
# It prints every table and column in your database so you can fix ATTENDANCE_SQL in db.py
from db import get_connection, read_php_config

print("Connecting with:", {**read_php_config(), "password": "****"})
conn = get_connection()
with conn.cursor() as cur:
    cur.execute("SHOW TABLES")
    tables = [row[0] for row in cur.fetchall()]
    for t in tables:
        cur.execute(f"SHOW COLUMNS FROM `{t}`")
        cols = [row[0] for row in cur.fetchall()]
        cur.execute(f"SELECT COUNT(*) FROM `{t}`")
        print(f"\n{t}  ({cur.fetchone()[0]} rows)\n   {', '.join(cols)}")
conn.close()