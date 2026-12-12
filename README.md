# EasyTravel — Travel Forum (Symfony)

The web version of a travel agency project developed at **ESPRIM** (engineering school, Tunisia). My part is the **forum module**: a small travel social network where users share photos of their trips, react, comment and follow their activity.

The desktop version of the same module, built with JavaFX, is here: [travel-forum-javafx](https://github.com/shayma1maj/travel-forum-javafx).

## Features

- **Posts**: create, edit and delete posts with a description and a photo
- **Reactions**: likes and emoji reactions on every post (AJAX, no page reload)
- **Comments**: add and delete comments
- **Post page**: detailed view of a post with its reactions and comments
- **User accounts**: registration, login, profile page and profile editing
- **Writing assistant**: suggestions for post descriptions, comments and destinations
- **Admin dashboard**: statistics, moderation of posts, comments and users, role management

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.1+, Symfony 6.4 |
| Templates | Twig |
| Database | MySQL, Doctrine ORM and migrations |
| Security | Symfony Security (authentication, roles) |
| Architecture | MVC: Controllers, Entities, Repositories, Forms |

## Data model

`User`, `Post`, `Comment`, `Reaction`. A post has many comments and reactions (deleted together with the post).

## Getting started

```bash
composer install
# set DATABASE_URL in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony serve
```

Then open http://127.0.0.1:8000/forum

## Author

**Chaima Majdoub**, Data Science & AI engineering student at ESPRIM, Tunisia.
