# คู่มือการตั้งค่า Google OAuth Login

## ขั้นตอนการตั้งค่า Google OAuth

### 1. สร้าง Google OAuth Application
1. ไปที่ [Google Cloud Console](https://console.cloud.google.com/)
2. สร้างโปรเจกต์ใหม่หรือเลือกโปรเจกต์ที่มีอยู่
3. เปิดใช้งาน Google+ API หรือ Google People API
4. ไปที่ "Credentials" → "Create Credentials" → "OAuth 2.0 Client ID"
5. เลือก "Web application"
6. เพิ่ม Authorized redirect URIs:
   - `http://localhost:8000/auth/google/callback` (สำหรับ development)
   - `https://yourdomain.com/auth/google/callback` (สำหรับ production)

### 2. เพิ่มข้อมูล Google OAuth ในไฟล์ .env
```env
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret  
GOOGLE_REDIRECT_URL=http://localhost:8000/auth/google/callback
```

### 3. การใช้งาน
- ผู้ใช้สามารถเลือกเข้าสู่ระบบด้วย Google ได้จากหน้า Login และ Register
- ระบบจะสร้างบัญชีใหม่อัตโนมัติถ้าอีเมลยังไม่มีในระบบ
- ถ้าอีเมลมีอยู่แล้ว ระบบจะเชื่อมโยงบัญชี Google กับบัญชีที่มีอยู่

### 4. ความปลอดภัย
- Password จะถูกสร้างแบบสุ่มสำหรับบัญชีที่สร้างผ่าน Google OAuth
- ผู้ใช้สามารถเปลี่ยน password ได้ในภายหลังถ้าต้องการ
- Email จะถูกยืนยันอัตโนมัติสำหรับบัญชีที่สร้างผ่าน Google

### 5. การทดสอบ
1. เริ่ม server: `php artisan serve`
2. ไปที่ `/login` หรือ `/register`
3. คลิกปุ่ม "Login with Google" หรือ "Register with Google"
4. ระบบจะ redirect ไป Google เพื่อ authorize
5. หลังจาก authorize สำเร็จ จะกลับมาที่หน้า `/home`

### 6. ปัญหาที่อาจพบ
- **"redirect_uri_mismatch"**: ตรวจสอบ URL ใน Google Console ให้ตรงกับ GOOGLE_REDIRECT_URL ในไฟล์ .env
- **"invalid_client"**: ตรวจสอบ GOOGLE_CLIENT_ID และ GOOGLE_CLIENT_SECRET
- **"access_denied"**: ผู้ใช้ยกเลิกการ authorize หรือปฏิเสธการเข้าถึงข้อมูล