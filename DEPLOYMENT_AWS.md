# AWS EC2 Deployment Guide

## Hosting Choice

Use AWS EC2 for the free hosting path. Heroku is not the right free option because Heroku removed free dynos and free data services. AWS currently offers a free plan and credits for new accounts, and one small EC2 instance can host Apache, PHP, MySQL, MongoDB, and Redis together for this internship project.

## Recommended Free Setup

- Provider: AWS
- Service: EC2
- Instance image: Ubuntu Server 22.04 LTS
- Instance size: `t3.micro` or `t2.micro`, whichever AWS marks free-tier eligible in the selected region
- Storage: 8 GB gp3
- Security group inbound rules:
  - SSH, TCP 22, from your IP address
  - HTTP, TCP 80, from anywhere

## Deployment Steps

From your local machine:

```powershell
Compress-Archive -Path .\project, .\deploy -DestinationPath .\guvi-auth-deploy.zip -Force
scp -i C:\Users\psuma\Downloads\suman-guvi-auth.pem .\guvi-auth-deploy.zip ubuntu@EC2_PUBLIC_IP:/tmp/guvi-auth-deploy.zip
ssh -i C:\Users\psuma\Downloads\suman-guvi-auth.pem ubuntu@EC2_PUBLIC_IP
```

On the EC2 instance:

```bash
sudo apt-get update
sudo apt-get install -y unzip
rm -rf /tmp/guvi
mkdir -p /tmp/guvi
unzip /tmp/guvi-auth-deploy.zip -d /tmp/guvi
chmod +x /tmp/guvi/deploy/aws/install-on-ubuntu.sh
sudo APP_SOURCE_DIR=/tmp/guvi/project /tmp/guvi/deploy/aws/install-on-ubuntu.sh
```

Open:

```text
http://EC2_PUBLIC_IP/guvi-auth/index.html
```

## What The Script Installs

- Apache
- PHP CLI and Apache PHP module
- PHP MySQL extension
- PHP Redis extension
- PHP MongoDB extension
- MySQL Server
- Redis Server
- MongoDB Server

## What The Script Configures

- Copies the app to `/var/www/html/guvi-auth`
- Creates the MySQL database `guvi_auth`
- Creates a dedicated MySQL user
- Imports `project/database/mysql_schema.sql`
- Creates the MongoDB profile index
- Generates `/var/www/html/guvi-auth/.env`
- Enables and starts Apache, MySQL, Redis, and MongoDB

## Cost Guardrails

- Stop the EC2 instance when not testing.
- Use one free-tier eligible EC2 instance only.
- Do not create RDS, DocumentDB, ElastiCache, NAT Gateway, or Load Balancer resources for this demo.
- Set an AWS billing alarm before leaving the instance running.

## Verification On EC2

```bash
systemctl status apache2 --no-pager
systemctl status mysql --no-pager
systemctl status redis-server --no-pager
systemctl status mongod --no-pager
php -m | grep -E "pdo_mysql|redis|mongodb"
```

Then verify in the browser:

1. Register a user.
2. Login.
3. Confirm `session_token` exists in browser localStorage.
4. Update the profile.
5. Logout.

## Troubleshooting

Apache logs:

```bash
sudo tail -f /var/log/apache2/error.log
```

Redis session check:

```bash
redis-cli keys 'session:*'
```

MySQL user check:

```bash
sudo mysql -e "SELECT id, full_name, email, created_at FROM guvi_auth.users;"
```

MongoDB profile check:

```bash
mongosh guvi_profiles --eval 'db.user_profiles.find().pretty()'
```
