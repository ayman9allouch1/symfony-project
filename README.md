# Symfony E-commerce Project

A modern e-commerce application built with Symfony framework featuring:
- User authentication and registration
- Product management with categories
- Shopping cart functionality
- Stripe payment integration

## Features

- User registration and login
- Product listing with categories
- Shopping cart
- Secure payment processing with Stripe
- Responsive design

## Requirements

- PHP 8.1 or higher
- Composer
- MySQL 5.7 or higher
- Node.js and npm (for assets)

## Installation

1. Clone the repository:
```bash
git clone https://github.com/ayman9allouch1/symfony-project.git
```

2. Install dependencies:
```bash
composer install
npm install
```

3. Set up the database:
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

4. Load fixtures (optional):
```bash
php bin/console doctrine:fixtures:load
```

5. Start the development server:
```bash
symfony server:start
```

## Configuration

Copy `.env.example` to `.env` and configure your environment variables:
- Database connection
- Stripe API keys
- Other application settings

## Security

- Never commit your `.env` file to version control
- Use environment variables for sensitive data
- Regularly update dependencies

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a new Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.
