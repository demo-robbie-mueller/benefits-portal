# Red Sentry Financial App - Custom Dockerfile
# Extends Firefly III with penetration testing vulnerabilities
FROM fireflyiii/core:latest

# Copy our customized files for vulnerabilities
COPY app/Http/Middleware/AuthenticationBypass.php /var/www/html/app/Http/Middleware/
COPY app/Http/Kernel.php /var/www/html/app/Http/
COPY app/Exceptions/DebugInformationExposure.php /var/www/html/app/Exceptions/
COPY app/Http/Controllers/DebugController.php /var/www/html/app/Http/Controllers/
COPY app/Http/Controllers/Auth/LoginController.php /var/www/html/app/Http/Controllers/Auth/
COPY app/Http/Controllers/Auth/RegisterController.php /var/www/html/app/Http/Controllers/Auth/
COPY app/Http/Controllers/Auth/ForgotPasswordController.php /var/www/html/app/Http/Controllers/Auth/
COPY app/Http/Controllers/Auth/ResetPasswordController.php /var/www/html/app/Http/Controllers/Auth/
COPY app/Http/Controllers/AttachmentController.php /var/www/html/app/Http/Controllers/
COPY app/Providers/VulnerableSessionServiceProvider.php /var/www/html/app/Providers/
COPY app/Repositories/User/UserRepository.php /var/www/html/app/Repositories/User/
COPY app/Repositories/Account/AccountRepository.php /var/www/html/app/Repositories/Account/
COPY app/User.php /var/www/html/app/
COPY resources/views/errors/debug-exposure.blade.php /var/www/html/resources/views/errors/
COPY resources/views/auth/register.blade.php /var/www/html/resources/views/auth/
COPY routes/web.php /var/www/html/routes/
COPY config/session.php /var/www/html/config/
COPY config/twigbridge.php /var/www/html/config/
COPY database/seeders/WeakCredentialsSeeder.php /var/www/html/database/seeders/
COPY database/seeders/ComprehensiveDataSeeder.php /var/www/html/database/seeders/
COPY app/Repositories/Account/AccountRepository.php /var/www/html/app/Repositories/Account/
COPY app/Repositories/Budget/BudgetRepository.php /var/www/html/app/Repositories/Budget/
COPY app/Repositories/Journal/JournalRepository.php /var/www/html/app/Repositories/Journal/
COPY database/seeders/DatabaseSeeder.php /var/www/html/database/seeders/
COPY app/Helpers/Attachments/AttachmentHelper.php /var/www/html/app/Helpers/Attachments/
COPY app/Support/JsonApi/Enrichments/SubscriptionEnrichment.php /var/www/html/app/Support/JsonApi/Enrichments/
COPY app/Transformers/BillTransformer.php /var/www/html/app/Transformers/

# Copy business logic vulnerability files
COPY app/Http/Middleware/IsAdmin.php /var/www/html/app/Http/Middleware/
COPY app/Rules/IsValidPositiveAmount.php /var/www/html/app/Rules/
COPY app/Rules/BelongsUser.php /var/www/html/app/Rules/
COPY app/Validation/AccountValidator.php /var/www/html/app/Validation/

# Copy IDOR vulnerability files
COPY app/Models/Account.php /var/www/html/app/Models/

# Copy customized .env file with sensitive data for file exposure vulnerability
COPY .env /var/www/html/.env

# Use safe nginx configuration (no 403 bypass)
COPY nginx_app.conf /etc/nginx/conf.d/default.conf

# Clear Laravel caches to ensure changes are loaded
RUN php artisan config:clear && \
    php artisan route:clear && \
    php artisan view:clear

# Expose port 8080
EXPOSE 8080
