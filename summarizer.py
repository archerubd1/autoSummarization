import sys, mysql.connector, nltk, PyPDF2, pytesseract, os
from PIL import Image
from sklearn.feature_extraction.text import TfidfVectorizer
import numpy as np

# Ensure this path matches your Tesseract installation
pytesseract.pytesseract.tesseract_cmd = r'C:\Program Files\Tesseract-OCR\tesseract.exe'
nltk.download('punkt', quiet=True)

def analyze_material(unit_id, file_path=None):
    try:
        db = mysql.connector.connect(host="localhost", user="root", password="root", database="astraal_lxp")
        cursor = db.cursor(dictionary=True)
        text = ""

        # 1. Extraction: PDF, Images, or DB Text
        if file_path and os.path.exists(file_path):
            ext = file_path.split('.')[-1].lower()
            if ext == 'pdf':
                with open(file_path, 'rb') as f:
                    pdf = PyPDF2.PdfReader(f)
                    for page in pdf.pages: text += page.extract_text() or ""
            elif ext in ['jpg', 'jpeg', 'png']:
                text = pytesseract.image_to_string(Image.open(file_path))
            
            cursor.execute("UPDATE content_units SET content_text=%s WHERE unit_id=%s", (text, unit_id))
        else:
            cursor.execute("SELECT content_text FROM content_units WHERE unit_id=%s", (unit_id,))
            row = cursor.fetchone()
            text = row['content_text'] if row else ""

        if not text or len(text.strip()) < 10:
            print("Error: No content found.")
            return

        # 2. AI Summarization (TF-IDF)
        sentences = nltk.sent_tokenize(text)
        if len(sentences) > 3:
            vectorizer = TfidfVectorizer(stop_words='english')
            matrix = vectorizer.fit_transform(sentences)
            scores = np.asarray(matrix.sum(axis=1)).flatten()
            top_idx = np.argsort(scores)
            
            short_sum = " ".join([sentences[i] for i in sorted(top_idx[-2:])])
            bullets = "\n".join(["- " + sentences[i].strip() for i in sorted(top_idx[-5:])])
        else:
            short_sum = bullets = text

        # 3. Store Results
        sql = "INSERT INTO content_summaries (unit_id, summary_type, summary_text) VALUES (%s, %s, %s) ON DUPLICATE KEY UPDATE summary_text=%s"
        cursor.execute(sql, (unit_id, 'short', short_sum, short_sum))
        cursor.execute(sql, (unit_id, 'bullet', bullets, bullets))
        
        db.commit()
        print("Success: Analysis Complete.")

    except Exception as e:
        print(f"Python Error: {str(e)}")
    finally:
        if 'db' in locals(): db.close()

if __name__ == "__main__":
    if len(sys.argv) > 1:
        u_id = sys.argv[1]
        f_path = sys.argv[2] if len(sys.argv) > 2 else None
        analyze_material(u_id, f_path)