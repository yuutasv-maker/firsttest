import json
import requests
import base64
import os
import mimetypes

CONFIG_FILE = 'config.json'

def load_config():
    with open(CONFIG_FILE, 'r', encoding='utf-8') as f:
        return json.load(f)

# The Events Calendar APIでは、画像のサポートとして
# 直接 /wp-json/wp/v2/media に画像をアップロードし、返ってきたIDを
# イベント作成時の "image" パラメータに渡すのが一般的です。

def upload_image(config, file_path):
    url = f"{config['WP_URL'].rstrip('/')}/wp-json/wp/v2/media"
    
    auth_string = f"{config['WP_USERNAME']}:{config['WP_APP_PASSWORD']}"
    auth_base64 = base64.b64encode(auth_string.encode('utf-8')).decode('utf-8')
    
    file_name = os.path.basename(file_path)
    mime_type, _ = mimetypes.guess_type(file_path)
    if not mime_type:
        mime_type = 'image/jpeg'
        
    headers = {
        'Content-Disposition': f'attachment; filename="{file_name}"',
        'Content-Type': mime_type,
        'X-Owl-Auth': f"Basic {auth_base64}"
    }

    print(f"Uploading image: {file_path}")
    try:
        with open(file_path, 'rb') as f:
            data = f.read()
            
        print(headers)
        response = requests.post(url, headers=headers, data=data)
        if response.status_code in (200, 201):
            media_info = response.json()
            print(f"Success! Media ID: {media_info.get('id')}")
            return media_info.get('id')
        else:
            print(f"WP Media Upload Failed: {response.status_code}")
            print(response.text)
            return None
    except Exception as e:
        print(f"Error: {e}")
        return None

def main():
    config = load_config()
    # ダミー用の画像を作成（1x1ピクセルやテキストだけの仮画像）
    dummy_img = "test_flyer.jpg"
    with open(dummy_img, "wb") as f:
        # A tiny valid JPEG or just some bytes for a test
        # Here we just write text, WP might reject it if it checks validity, 
        # so let's better use a very basic valid structure if we can, or just let it fail naturally.
        # This is strictly a test of the REST endpoint payload.
        f.write(b"NOT A REAL IMAGE")

    print("Created test_flyer.jpg")
    media_id = upload_image(config, dummy_img)
    print(f"Returned media ID: {media_id}")
    
    # 削除 (後で失敗してもいいように)
    if os.path.exists(dummy_img):
        os.remove(dummy_img)

if __name__ == '__main__':
    main()
