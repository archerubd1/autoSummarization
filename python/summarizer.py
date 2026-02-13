import sys
import mysql.connector
import nltk
from sklearn.feature_extraction.text import TfidfVectorizer
import numpy as np
from text_utils import clean_text, generate_hash

MODEL_VERSION = "ASLM_v1.0"

unit_id = int(sys.argv[1])
summary_type = sys.argv[2] if len(sys.argv) > 2 else "short"

db = mysql.connector.connect(
    host="localhost",
    user="db_user",
    password="db_password",
    database="astraal_lxp"
)

cursor = db.cursor(dictionary=True)

cursor.execute("""
SELECT content_text FROM content_units WHERE unit_id=%s
""", (unit_id,))
row = cursor.fetchone()

if not row:
    sys.exit("No content found.")

text = clean_text(row['content_text'])
input_hash = generate_hash(text)

sentences = nltk.sent_tokenize(text)

if len(sentences) < 3:
    summary = text
else:
    vectorizer = TfidfVectorizer()
    X = vectorizer.fit_transform(sentences)
    scores = np.sum(X.toarray(), axis=1)

    ranked = sorted(
        zip(sentences, scores),
        key=lambda x: x[1],
        reverse=True
    )

    if summary_type == "short":
        top_n = 3
    elif summary_type == "medium":
        top_n = 5
    elif summary_type == "bullet_points":
        top_n = 5
    else:
        top_n = 4

    selected = [r[0] for r in ranked[:top_n]]

    if summary_type == "bullet_points":
        summary = "\n".join([f"- {s}" for s in selected])
    else:
        summary = " ".join(selected)

cursor.execute("""
DELETE FROM content_summaries
WHERE unit_id=%s AND summary_type=%s
""", (unit_id, summary_type))

cursor.execute("""
INSERT INTO content_summaries
VALUES (%s,%s,%s,%s,NOW())
""", (unit_id, summary_type, summary, MODEL_VERSION))

cursor.execute("""
INSERT INTO summary_audit_log
VALUES (%s,%s,%s,NOW())
""", (unit_id, MODEL_VERSION, input_hash))

db.commit()
db.close()
