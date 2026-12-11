# AI Attendance Analytics & Risk Prediction (College Attendance System)

Python + Flask + pandas + scikit-learn module. Reads the same MySQL database as the PHP project.

## Setup (once)
    cd ai_analytics
    pip install -r requirements.txt
    python check_db.py          # prints your tables + columns
Open db.py and edit ATTENDANCE_SQL so it returns the columns: student, date, status.

## Run (XAMPP Apache + MySQL must be running)
    python app.py
Open http://127.0.0.1:5000

## Add to the PHP sidebar (e.g. in includes/ sidebar file)
    <a href="http://127.0.0.1:5000/" target="_blank">AI Analytics</a>

## How it works
1. Pattern analysis : average attendance per weekday, worst day.
2. Prediction      : Linear Regression on each student's running attendance % -> value after 10 more classes.
3. Risk score      : (75 - current)*2 + (75 - predicted)*2, each part only if below 75, max 100.
                     High >= 40, Medium >= 10, else Low.
4. Below 75%       : flagged Yes/No for every student.