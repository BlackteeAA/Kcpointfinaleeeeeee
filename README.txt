KC Points (Docker + PHP + MySQL)

วิธีรัน:
1) ติดตั้ง Docker Desktop
2) เปิด Terminal/PowerShell ในโฟลเดอร์โปรเจกต์
3) รันคำสั่ง:
   docker compose up -d

เปิดใช้งาน:
- เว็บ:       http://localhost:8080
- phpMyAdmin:http://localhost:8081
  user: root
  pass: root
 
โค้ด reset คะแนนรันใน sql phpMyAdmin user
UPDATE users SET points = 0;
