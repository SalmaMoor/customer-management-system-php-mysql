# Customer Management System

A PHP and MySQL web application for managing customers, products, sales orders, service requests and customer interactions.

## Features

- Create, edit and delete customers and products where references allow.
- Create single-product orders, track payment and delivery, and restore stock when cancelling an undelivered order.
- Record customer interactions and open or close service requests.
- View dashboard counts and browse records.

## Technology

PHP 8.3, PDO, MySQL 8.4, HTML and CSS. Docker Compose provides the local development environment.

## Run locally with Docker

Install Docker with Compose, then run these commands from the project directory.

```bash
cp .env.example .env
nano .env
docker compose up --build
```

Set both passwords in `.env` to unique random values before starting. Open [http://localhost:8080](http://localhost:8080). The database initializes with the schema and fictional sample records on first startup.

To stop the services, run `docker compose down`. The database volume is retained. To reset it, `docker compose down -v` permanently deletes the local database volume.

## Project structure

- `public/` — web entry point and stylesheet
- `src/` — database connection and request handlers
- `database/` — schema and fictional seed data
- `compose.yaml` and `Dockerfile` — local runtime

## Security and scope

This is a local educational demo. It includes prepared statements, output escaping and CSRF tokens. It has no user authentication or authorization. Do not expose it to the public internet or use real customer data without adding access controls and reviewing security. The web port is bound to localhost.

## Background

Based on the Customer Management System database course project by Salma Morsy and Ahmed Gaber Younes Mohamed. The PHP application and schema have been cleaned up for this standalone demo. Orders currently contain one product each.

## Application screenshots

[View original course application screenshots](docs/report-screenshots/README.md)
