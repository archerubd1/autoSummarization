import hashlib
import re

def clean_text(text):
    text = re.sub(r'\s+', ' ', text)
    return text.strip()

def generate_hash(text):
    return hashlib.sha256(text.encode()).hexdigest()
