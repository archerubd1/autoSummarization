import sys
import mysql.connector
import nltk
from sklearn.feature_extraction.text import TfidfVectorizer, CountVectorizer
import numpy as np
import hashlib

nltk.download('punkt')

unit_id = sys.argv[1]

db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="root",
    database="astraal_lxp"
)

cursor = db.cursor(dictionary=True)

# Get content
cursor.execute("SELECT content_text, course_id FROM content_units WHERE unit_id=%s",(unit_id,))
row = cursor.fetchone()

if not row:
    sys.exit()

text = row['content_text']
course_id = row['course_id']

# Check if disabled
cursor.execute("SELECT enabled FROM summarization_settings WHERE course_id=%s",(course_id,))
setting = cursor.fetchone()

if setting and setting['enabled'] == 0:
    sys.exit()

sentences = nltk.sent_tokenize(text)

def generate_summary(top_n):
    vectorizer = TfidfVectorizer(stop_words='english')
    X = vectorizer.fit_transform(sentences)
    scores = np.sum(X.toarray(), axis=1)
    ranked = sorted(zip(sentences, scores), key=lambda x: x[1], reverse=True)
    return [r[0] for r in ranked[:top_n]]

def extract_keywords(text, top_n=10):
    cv = CountVectorizer(stop_words='english')
    matrix = cv.fit_transform([text])
    counts = matrix.toarray()[0]
    words = cv.get_feature_names_out()
    ranked = sorted(zip(words, counts), key=lambda x: x[1], reverse=True)
    return [w[0] for w in ranked[:top_n]]

# Generate summaries
short_summary = " ".join(generate_summary(3))
medium_summary = " ".join(generate_summary(6))
bullet_summary = "\n".join(["• " + s for s in generate_summary(5)])
revision_notes = "\n".join(["• " + s for s in generate_summary(8)])

keywords = ", ".join(extract_keywords(text))

self_test = ""
for s in generate_summary(5):
    self_test += "Q: Explain - " + s + "\n\n"

summaries = {
    "short": short_summary,
    "medium": medium_summary,
    "bullet_points": bullet_summary,
    "revision_notes": revision_notes,
    "key_terms": keywords,
    "self_test": self_test
}

for type_name, content in summaries.items():
    cursor.execute("""
    INSERT INTO content_summaries
    (unit_id, summary_type, summary_text, model_version, generated_on)
    VALUES (%s,%s,%s,%s,NOW())
    """,(unit_id,type_name,content,'ASLM_v3.0'))

# Audit log
input_hash = hashlib.md5(text.encode()).hexdigest()

cursor.execute("""
INSERT INTO summary_audit_log
(unit_id, model_version, input_hash, generated_on)
VALUES (%s,%s,%s,NOW())
""",(unit_id,'ASLM_v3.0',input_hash))

db.commit()