# College Attendance System - AI Attendance Analytics & Risk Prediction
# Run:  pip install -r requirements.txt   then   python app.py   then open http://127.0.0.1:5000
from datetime import date

import numpy as np
import pandas as pd
from flask import Flask, render_template
try:
    from sklearn.linear_model import LinearRegression
    USE_SKLEARN = True
except Exception:            # blocked by a Windows policy -> use numpy instead (same maths)
    USE_SKLEARN = False

from db import load_data

app = Flask(__name__)

LIMIT = 75      # minimum attendance %
FUTURE = 10     # predict attendance after 10 more classes
PHP_BASE = "http://localhost/CollegeAttendanceSystem"   # EDIT if your XAMPP folder name is different


def analyse(df):
    """For every student: current %, predicted %, risk score, risk level."""
    result = []
    for name, g in df.sort_values("date").groupby("student"):
        # 1. Current attendance %
        current = float(g["present"].mean() * 100)

        # 2. AI prediction: Linear Regression on the running attendance %
        if len(g) >= 8:
            running = (g["present"].cumsum() / np.arange(1, len(g) + 1) * 100).to_numpy()
            x = np.arange(len(g))
            # fit a straight line through the running attendance % (skip first 5 classes, too jumpy)
            if USE_SKLEARN:
                model = LinearRegression().fit(x[5:].reshape(-1, 1), running[5:])
                predicted = float(model.predict([[len(g) + FUTURE]])[0])
            else:
                slope, intercept = np.polyfit(x[5:], running[5:], 1)   # same least-squares line
                predicted = float(slope * (len(g) + FUTURE) + intercept)
            predicted = float(np.clip(predicted, 0, 100))
        else:
            predicted = current          # too few classes to see a trend

        # 3. Risk score = points below 75% now + points below 75% in future (each counted twice)
        risk = min(100, max(0, LIMIT - current) * 2 + max(0, LIMIT - predicted) * 2)
        level = "High" if risk >= 40 else "Medium" if risk >= 10 else "Low"

        result.append({"name": str(name), "current": round(current, 1),
                       "predicted": round(predicted, 1), "risk": round(risk),
                       "level": level, "below": bool(current < LIMIT)})
    return sorted(result, key=lambda s: -s["risk"])


def weekday_pattern(df):
    """Pattern analysis: average attendance for each day of the week."""
    days = df.groupby(df["date"].dt.day_name())["present"].mean() * 100
    order = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"]
    return {d: round(float(days[d]), 1) for d in order if d in days.index}


@app.route("/")
def home():
    df, source, message = load_data()
    df["date"] = pd.to_datetime(df["date"], errors="coerce")
    df = df.dropna(subset=["date"])
    df["present"] = df["status"].astype(str).str.strip().str.lower() \
                      .isin(["present", "p", "1", "late", "l"]).astype(int)

    students = analyse(df)
    pattern = weekday_pattern(df)
    stats = {
        "total": len(students),
        "below": sum(s["below"] for s in students),
        "will_fall": sum((not s["below"]) and s["predicted"] < LIMIT for s in students),
        "high": sum(s["level"] == "High" for s in students),
        "average": round(float(df["present"].mean() * 100), 1),
    }
    return render_template("index.html", students=students, pattern=pattern,
                           worst_day=min(pattern, key=pattern.get), limit=LIMIT, stats=stats,
                           today=date.today().strftime("%A, %d %B %Y"),
                           source=source, message=message, php=PHP_BASE)


if __name__ == "__main__":
    app.run(debug=True)