#!/bin/bash

echo "Запуск проекта конвертации валют..."

# Проверка наличия .env файла
if [ ! -f .env ]; then
    echo "Создание .env файла..."
    cp .env.example .env 2>/dev/null || echo "Создайте .env файл вручную"
fi

# Запуск контейнеров
echo "Запуск Docker контейнеров..."
docker-compose up -d --build

# Ожидание готовности PostgreSQL
echo "Ожидание готовности базы данных..."
sleep 10

# Установка зависимостей PHP
echo "Установка зависимостей PHP..."
docker-compose exec -T php composer install --no-interaction

# Установка зависимостей Node.js
echo "Установка зависимостей Node.js..."
docker-compose exec -T php npm install

# Выполнение миграций
echo "Выполнение миграций базы данных..."
docker-compose exec -T php php bin/console doctrine:migrations:migrate --no-interaction

# Сборка фронтенда
echo "Сборка фронтенда..."
docker-compose exec -T php npm run build

echo "Проект готов!"
echo "Админ-панель доступна по адресу: http://localhost:8080/admin"
echo "API доступно по адресу: http://localhost:8080/api/currencies"

