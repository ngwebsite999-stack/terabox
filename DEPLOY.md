# নতুন সার্ভারে বসানোর নিয়ম (দ্রুত ভিডিও চালানোর জন্য)

## ১. সার্ভার নিন
- **VPS** নিন (Hetzner, Contabo, DigitalOcean ইত্যাদি)। Ubuntu 22.04 বা 24.04, ১ CPU / ১ জিবি RAM হলেই শুরু করা যায়।
- দর্শক যেখানে বেশি, তার কাছের লোকেশন নিন (বাংলাদেশের জন্য সিঙ্গাপুর বা মুম্বাই)।
- ব্যান্ডউইথ বেশি দেওয়া প্ল্যান নিন। একজন ২ জিবি ভিডিও পুরো দেখলে সার্ভার থেকে প্রায় ২ জিবি বের হয়।

## ২. সফটওয়্যার বসান
```
sudo apt update
sudo apt install -y nginx php-fpm php-curl php-mbstring php-mysql php-gd mariadb-server certbot python3-certbot-nginx
```

## ৩. ফাইল তুলুন
```
sudo mkdir -p /var/www/tb
# এই ফোল্ডারের সব ফাইল (.htaccess, .user.ini সহ) /var/www/tb এ কপি করুন
sudo chown -R www-data:www-data /var/www/tb
```

## ৩.১ ডাটাবেজ বানান (ইউজার সিস্টেমের জন্য)
```
sudo mysql -e "CREATE DATABASE tb CHARACTER SET utf8mb4; CREATE USER 'tb'@'localhost' IDENTIFIED BY 'একটা-শক্ত-পাসওয়ার্ড'; GRANT ALL ON tb.* TO 'tb'@'localhost'; FLUSH PRIVILEGES;"
```
অ্যাডমিন প্যানেলের "ডাটাবেজ" অংশে Host = `localhost`, Database = `tb`, User = `tb` আর পাসওয়ার্ড দিন।

## ৪. nginx চালু করুন
1. `nginx.conf.example` খুলে `yourdomain.com` আর PHP ভার্সন (`php8.3-fpm.sock`) ঠিক করুন।
2. ```
   sudo cp nginx.conf.example /etc/nginx/sites-available/tb
   sudo ln -s /etc/nginx/sites-available/tb /etc/nginx/sites-enabled/tb
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t && sudo systemctl reload nginx
   ```
3. HTTPS: `sudo certbot --nginx -d yourdomain.com`

## ৫. একসাথে বেশি জন দেখার জন্য (গুরুত্বপূর্ণ)
একজন ভিডিও দেখলে একটা PHP worker পুরো সময় ব্যস্ত থাকে। `/etc/php/8.3/fpm/pool.d/www.conf` এ:
```
pm = dynamic
pm.max_children = 30
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 10
```
তারপর `sudo systemctl restart php8.3-fpm`। (প্রতিটা worker প্রায় ২০-৩০ MB RAM নেয়; ১ জিবি RAM-এ ২০-৩০টা ঠিক আছে।)

## ৬. প্রথমবার
1. `https://yourdomain.com/?admin` এ গিয়ে ডিফল্ট পাসওয়ার্ড `admin123` দিয়ে ঢুকুন, **সঙ্গে সঙ্গে পাসওয়ার্ড বদলান**।
2. TeraBox-এর পুরো কুকি পেস্ট করে সেভ করুন।
3. একটা বড় ভিডিও চালিয়ে দেখুন, মাঝখানে স্কিপও করুন।

## cPanel / Apache হোস্ট হলে
nginx অংশ লাগবে না। ফাইল তুললেই `.htaccess` আর `.user.ini` কাজ করবে। হোস্ট কোম্পানিকে জিজ্ঞেস করুন "PHP স্ক্রিপ্ট কতক্ষণ চলতে পারে, আর ভিডিও স্ট্রিম চলবে কি?"

## Cloudflare ব্যবহার করলে
ডোমেইনে কমলা মেঘ (Proxy) বন্ধ রাখুন, **DNS only** রাখুন। নইলে ভিডিও ট্রাফিক আটকাতে পারে।

## ডাটা জমে থাকে কি?
- সার্ভারে ভিডিও কখনো সেভ হয় না। TeraBox থেকে এসে সরাসরি দর্শকের কাছে চলে যায়।
- ভিডিওর উত্তরে `no-store` দেওয়া আছে, তাই ব্রাউজার ফাইলটা জমা রাখে না।
- প্লেয়ার বন্ধ করলে বা পেজ ছাড়লে ডাউনলোড থেমে যায় ও বাফারের ডাটা ফেলে দেওয়া হয়।

## ইউজার সিস্টেম (লিংকের সীমাসহ)
**InfinityFree-তে ডাটাবেজ:** Control Panel → MySQL Databases → ডাটাবেজ বানান → Host, Database Name, User Name নোট করুন (পাসওয়ার্ড = হোস্টিং অ্যাকাউন্টের পাসওয়ার্ড)। এগুলো অ্যাডমিন প্যানেলের "ডাটাবেজ" অংশে দিয়ে "সেভ করে টেস্ট করুন" চাপুন। টেবিল নিজে থেকেই তৈরি হবে।

**ইউজার বানানো:** অ্যাডমিন প্যানেলের "ইউজার" অংশে নাম, পাসওয়ার্ড ও লিংকের সীমা দিন (ফাঁকা = আনলিমিটেড)। সীমা "মোট", "প্রতিদিন" বা "প্রতি মাসে" হতে পারে। ইউজার প্যানেলে বাকি কয়টা লিংক খুলতে পারবে তা দেখায়।

**চালু করা:** ডাটাবেজ ঠিক হলে "ইউজার সিস্টেম চালু" টিক দিন। তখন লগইন ছাড়া কেউ লিংক খুলতে পারবে না। আপনি অ্যাডমিন হিসেবে লগইন থাকলে সীমা ছাড়াই ব্যবহার করতে পারবেন।

**লোগো:** অ্যাডমিন প্যানেলের "লোগো" অংশ থেকে ছবি আপলোড করলে সাইটের নামের পাশে গোল ফ্রেমে দেখাবে। `uploads` ফোল্ডারে লেখার পারমিশন (755) থাকতে হবে।
