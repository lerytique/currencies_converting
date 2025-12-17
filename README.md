# Модуль конвертации валют

Модуль для хранения и конвертации валют на базе Symfony 6.4, PostgreSQL и Vue.js.

## Возможности

- Управление валютами через админ-панель
- Автоматическое обновление курсов валют с freecurrencyapi.com
- Конвертация валют через сервис
- Просмотр курсов валют в админ-панели
- REST API для работы с валютами и конвертацией

## Требования

- Docker и Docker Compose
- API ключ от freecurrencyapi.com

## Получение API ключа

1. **Перейдите на сайт**: https://freecurrencyapi.com/
2. **Зарегистрируйтесь** или **войдите** в существующий аккаунт
3. **Найдите раздел API Keys**:
   - После входа в личный кабинет найдите раздел "API Keys", "Dashboard" или "My Account"
   - Обычно это находится в верхнем меню или в боковой панели
4. **Скопируйте ваш API ключ** - он будет выглядеть как строка символов (например: `fca_live_abc123xyz...`)

## Установка

### Быстрый старт

1. **Клонируйте проект или создайте директорию**

2. **Настройте переменные окружения**

   Создайте файл `.env` в корне проекта и добавьте следующие переменные:

   ```env
   APP_ENV=dev
   APP_SECRET=your-secret-key-change-this-in-production

   ###> Database credentials ###
   POSTGRES_DB=currencies_db
   POSTGRES_USER=currencies_user
   POSTGRES_PASSWORD=currencies_password

   DATABASE_URL="postgresql://currencies_user:currencies_password@postgres:5432/currencies_db?serverVersion=15&charset=utf8"
   ###< Database credentials ###

   ###> freecurrencyapi ###
   FREECURRENCYAPI_KEY=your-api-key-here
   FREECURRENCYAPI_BASE_URL=https://api.freecurrencyapi.com/v1
   ###< freecurrencyapi ###
   ```

   **Важно**: Замените `your-api-key-here` на ваш реальный API ключ от freecurrencyapi.com

3. **Запустите проект**

   Используйте скрипт для автоматической установки:
   ```bash
   ./start.sh
   ```

   Или выполните команды вручную:
   ```bash
   # Запуск контейнеров
   docker-compose up -d --build

   # Установка зависимостей PHP
   docker-compose exec php composer install

   # Установка зависимостей Node.js
   docker-compose exec php npm install

   # Выполнение миграций
   docker-compose exec php php bin/console doctrine:migrations:migrate

   # Сборка фронтенда
   docker-compose exec php npm run build
   ```

4. **Обновите курсы валют**

   ```bash
   docker-compose exec php php bin/console app:update-exchange-rates
   ```

5. **Откройте в браузере**

   - Админ-панель: http://localhost:8080/admin
   - API: http://localhost:8080/api/currencies
   - Vite dev-сервер (для разработки): http://localhost:5173

## Использование

### Обновление курсов валют

Для обновления курсов валют выполните команду:
```bash
docker-compose exec php php bin/console app:update-exchange-rates
```

Для обновления курсов на конкретную дату:
```bash
docker-compose exec php php bin/console app:update-exchange-rates --date=2024-01-15
```

### Настройка автоматического обновления

Для ежедневного обновления курсов добавьте в cron:
```bash
0 0 * * * cd /path/to/project && docker-compose exec -T php php bin/console app:update-exchange-rates
```

Или используйте планировщик задач вашей системы.

### Использование сервиса конвертации

```php
use App\Service\CurrencyConverterService;

// В контроллере или сервисе
$converter = $this->get(CurrencyConverterService::class);
$result = $converter->convert(123, 'USD', 'RUB');
```

### API Endpoints

#### Получить список валют
```bash
GET /api/currencies
```

Пример:
```bash
curl http://localhost:8080/api/currencies
```

#### Конвертировать валюту
```bash
POST /api/currencies/convert
Content-Type: application/json

{
    "amount": 123,
    "from": "USD",
    "to": "RUB"
}
```

Пример:
```bash
curl -X POST http://localhost:8080/api/currencies/convert \
  -H "Content-Type: application/json" \
  -d '{"amount": 100, "from": "USD", "to": "RUB"}'
```

#### Админ-панель
```bash
GET /admin
```

#### Управление валютами (админ)
```bash
GET    /admin/currencies          - список валют
POST   /admin/currencies          - создать валюту
PUT    /admin/currencies/{id}     - обновить валюту
DELETE /admin/currencies/{id}     - удалить валюту
```

#### Просмотр курсов (админ)
```bash
GET /admin/exchange-rates?date=2024-01-15
```

## Разработка

### Запуск Vite dev-сервера

Для разработки с hot-reload фронтенда:

```bash
# В отдельном терминале
docker-compose exec php npm run dev
```

Vite dev-сервер будет доступен по адресу: http://localhost:5173

### Порты приложения

- **Nginx (Symfony + собранный фронтенд)**: http://localhost:8080
- **Vite dev-сервер**: http://localhost:5173
- **PostgreSQL**: localhost:5432

## Структура проекта

```
currencies_converting/
├── assets/              # Vue.js компоненты и JS файлы
├── config/              # Конфигурация Symfony
├── docker/              # Docker конфигурация
├── migrations/          # Миграции базы данных
├── public/              # Публичная директория
├── src/
│   ├── Command/         # Консольные команды
│   ├── Controller/      # Контроллеры
│   ├── Entity/          # Сущности Doctrine
│   ├── Repository/      # Репозитории
│   └── Service/         # Бизнес-логика
└── templates/           # Twig шаблоны
```

## Структура базы данных

- `currencies` - таблица валют
- `exchange_rates` - таблица курсов валют

## Решение проблем

### Ошибка подключения к базе данных
Убедитесь, что PostgreSQL контейнер запущен:
```bash
docker-compose ps
```

### Ошибка API
Проверьте, что API ключ указан правильно в `.env` файле. После изменения `.env` перезапустите контейнер:
```bash
docker-compose restart php
```

Для проверки работы API выполните:
```bash
docker-compose exec php php bin/console app:update-exchange-rates
```

### Ошибки фронтенда
Очистите кэш и пересоберите:
```bash
docker-compose exec php npm run build
```

## Примечания

- Убедитесь, что API ключ от freecurrencyapi.com действителен
- Курсы валют обновляются один раз в день
- Старые курсы хранятся в базе данных для исторических запросов
- Для работы конвертации необходимо, чтобы хотя бы одна валюта имела курс относительно другой
- **Бесплатный план**: freecurrencyapi.com предоставляет бесплатный план с ограниченным количеством запросов в месяц
- **Безопасность**: Никогда не коммитьте файл `.env` в git - он уже добавлен в `.gitignore`
- **Production**: Для production окружения используйте отдельный файл `.env.local` или систему секретов Symfony
