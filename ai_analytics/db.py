# db.py - connects to the SAME MySQL database that your PHP project uses.
import os
import re

import numpy as np
import pandas as pd
import pymysql

HERE = os.path.dirname(os.path.abspath(__file__))
CONFIG_PHP = os.path.join(HERE, "..", "config.php")      # your PHP config file

# =====================================================================
#  EDIT THIS QUERY to match your tables.   (run  python check_db.py  to see them)
#  It MUST return exactly these 3 columns:  student , date , status
#     student = student name (or roll no)      date = class date
#     status  = 'Present' or 'Absent'  (Late is counted as present)
# =====================================================================
ATTENDANCE_SQL = """
SELECT
    u.full_name       AS student,
    a.attendance_date AS date,
    a.status          AS status
FROM attendance a
JOIN users u ON u.id = a.student_id
WHERE u.role = 'student'
  AND u.status = 'active'
ORDER BY a.attendance_date
"""


def read_php_config():
    """Reads DB host/user/password/name from ../config.php (define('DB_HOST','localhost'); ...)."""
    names = {
        "host": ["db_host", "dbhost", "db_server", "servername", "hostname", "host"],
        "user": ["db_user", "db_username", "dbuser", "username", "user"],
        "password": ["db_pass", "db_password", "dbpass", "password", "pass"],
        "database": ["db_name", "db_database", "dbname", "database"],
    }
    cfg = {"host": "localhost", "user": "root", "password": "", "database": "college_attendance"}
    try:
        code = open(CONFIG_PHP, encoding="utf-8", errors="ignore").read()
        for key, aliases in names.items():
            for a in aliases:
                m = re.search(r"""(?:define\(\s*['"]%s['"]\s*,|\$%s\s*=)\s*['"]([^'"]*)['"]"""
                              % (re.escape(a), re.escape(a)), code, re.I)
                if m:
                    cfg[key] = m.group(1)
                    break
    except OSError:
        pass
    # optional overrides:  set DB_HOST, DB_USER, DB_PASS, DB_NAME as environment variables
    cfg["host"] = os.getenv("DB_HOST", cfg["host"])
    cfg["user"] = os.getenv("DB_USER", cfg["user"])
    cfg["password"] = os.getenv("DB_PASS", cfg["password"])
    cfg["database"] = os.getenv("DB_NAME", cfg["database"])
    return cfg


def get_connection():
    c = read_php_config()
    return pymysql.connect(host=c["host"], user=c["user"], password=c["password"],
                           database=c["database"], connect_timeout=5)


def demo_data():
    """Fake data, used only when the database cannot be read."""
    rng = np.random.default_rng(1)
    rows = []
    for i in range(1, 13):
        chance = rng.choice([0.95, 0.85, 0.7, 0.55])
        for d in pd.bdate_range(end=pd.Timestamp.today(), periods=40):
            rows.append([f"Student {i}", d, "Present" if rng.random() < chance else "Absent"])
    return pd.DataFrame(rows, columns=["student", "date", "status"])


def load_data():
    """Returns (dataframe, source, message). source is 'database' or 'demo'."""
    if os.getenv("ATTENDANCE_DEMO") == "1":
        return demo_data(), "demo", "Demo mode is switched on"
    try:
        conn = get_connection()
        try:
            with conn.cursor() as cur:
                cur.execute(ATTENDANCE_SQL)
                columns = [d[0].lower() for d in cur.description]
                df = pd.DataFrame(list(cur.fetchall()), columns=columns)
        finally:
            conn.close()
        if not {"student", "date", "status"} <= set(df.columns):
            raise ValueError("Query must return columns: student, date, status")
        if df.empty:
            raise ValueError("Query returned 0 rows (no attendance marked yet)")
        return df, "database", read_php_config()["database"]
    except Exception as e:
        return demo_data(), "demo", f"{type(e).__name__}: {str(e)[:180]}"