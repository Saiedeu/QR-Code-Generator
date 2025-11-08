# Cross-Device Login Upgrade

## Database Setup
Run this SQL to create the `remember_tokens` table:

```sql
CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_agent` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `remember_tokens_ibfk_1` 
    FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) 
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Key Changes

1. **Updated Files**:
   - `includes/config.php`: Better session handling
   - `includes/auth.php`: New auth functions
   - `database/remember_tokens.sql`: Token table SQL

2. **New Features**:
   - "Remember Me" functionality
   - Cross-device session support
   - Enhanced security
   - Automatic session management

3. **Testing**:
   - Test login/logout on different devices
   - Verify "Remember Me" works
   - Check session timeouts

## Troubleshooting
- If sessions don't persist, check server timezone
- Ensure PHP has write access to session directory
- Check PHP error logs for issues
