.PHONY: up down bash migrate fresh queue logs build

up:
	docker-compose up -d

down:
	docker-compose down

build:
	docker-compose build

bash:
	docker-compose exec app bash

migrate:
	docker-compose exec app php artisan migrate

fresh:
	docker-compose exec app php artisan migrate:fresh --seed

queue:
	docker-compose exec app php artisan queue:work

logs:
	docker-compose logs -f app
