<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250504224901 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE product_color (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, color_name VARCHAR(50) NOT NULL, color_code VARCHAR(7) NOT NULL, image_on VARCHAR(255) NOT NULL, image_off VARCHAR(255) NOT NULL, sort_order INT NOT NULL, INDEX IDX_C70A33B54584665A (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_color ADD CONSTRAINT FK_C70A33B54584665A FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_colors DROP FOREIGN KEY product_colors_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE product_colors
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE categories CHANGE description description LONGTEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX slug ON categories
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_3AF34668989D9B62 ON categories (slug)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE galleries CHANGE description description LONGTEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE home_content CHANGE description description LONGTEXT DEFAULT NULL, CHANGE updated_at updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items DROP FOREIGN KEY order_items_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items DROP FOREIGN KEY order_items_ibfk_2
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX order_id ON order_items
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_62809DB08D9F6D38 ON order_items (order_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX product_id ON order_items
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_62809DB04584665A ON order_items (product_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items ADD CONSTRAINT order_items_ibfk_1 FOREIGN KEY (order_id) REFERENCES orders (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items ADD CONSTRAINT order_items_ibfk_2 FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders DROP FOREIGN KEY orders_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders CHANGE shipping_address shipping_address LONGTEXT DEFAULT NULL, CHANGE billing_address billing_address LONGTEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX order_number ON orders
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_E52FFDEE551F0F81 ON orders (order_number)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX user_id ON orders
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_E52FFDEEA76ED395 ON orders (user_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders ADD CONSTRAINT orders_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images DROP FOREIGN KEY product_images_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images ADD image_off VARCHAR(255) NOT NULL, CHANGE image_url image_on VARCHAR(255) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX product_id ON product_images
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_8263FFCE4584665A ON product_images (product_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images ADD CONSTRAINT product_images_ibfk_1 FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products DROP FOREIGN KEY products_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products DROP FOREIGN KEY products_ibfk_2
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products CHANGE description description LONGTEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', CHANGE updated_at updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX sku ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_B3BA5A5AF9038C4 ON products (sku)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX category_id ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_B3BA5A5A12469DE2 ON products (category_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX subcategory_id ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_B3BA5A5A5DC6FE57 ON products (subcategory_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products ADD CONSTRAINT products_ibfk_1 FOREIGN KEY (category_id) REFERENCES categories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products ADD CONSTRAINT products_ibfk_2 FOREIGN KEY (subcategory_id) REFERENCES subcategories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE spotlight_articles ADD is_featured TINYINT(1) NOT NULL, CHANGE content content LONGTEXT DEFAULT NULL, CHANGE publish_date publish_date DATE DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories DROP FOREIGN KEY subcategories_ibfk_1
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories CHANGE category_id category_id INT NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_6562A1CB989D9B62 ON subcategories (slug)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX category_id ON subcategories
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_6562A1CB12469DE2 ON subcategories (category_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories ADD CONSTRAINT subcategories_ibfk_1 FOREIGN KEY (category_id) REFERENCES categories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD phone VARCHAR(20) DEFAULT NULL, CHANGE email email VARCHAR(255) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX email ON users
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX UNIQ_1483A5E9E7927C74 ON users (email)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE messenger_messages CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', CHANGE available_at available_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', CHANGE delivered_at delivered_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE product_colors (id INT AUTO_INCREMENT NOT NULL, product_id INT NOT NULL, color_name VARCHAR(50) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, color_code VARCHAR(7) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, image_url VARCHAR(255) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_general_ci`, sort_order INT NOT NULL, INDEX product_id (product_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_general_ci` ENGINE = InnoDB COMMENT = '' 
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_colors ADD CONSTRAINT product_colors_ibfk_1 FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_color DROP FOREIGN KEY FK_C70A33B54584665A
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE product_color
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE categories CHANGE description description TEXT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX uniq_3af34668989d9b62 ON categories
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX slug ON categories (slug)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE galleries CHANGE description description TEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE home_content CHANGE description description TEXT DEFAULT NULL, CHANGE updated_at updated_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE messenger_messages CHANGE created_at created_at DATETIME NOT NULL, CHANGE available_at available_at DATETIME NOT NULL, CHANGE delivered_at delivered_at DATETIME DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders DROP FOREIGN KEY FK_E52FFDEEA76ED395
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders CHANGE shipping_address shipping_address TEXT DEFAULT NULL, CHANGE billing_address billing_address TEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX uniq_e52ffdee551f0f81 ON orders
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX order_number ON orders (order_number)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_e52ffdeea76ed395 ON orders
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX user_id ON orders (user_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE orders ADD CONSTRAINT FK_E52FFDEEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items DROP FOREIGN KEY FK_62809DB08D9F6D38
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items DROP FOREIGN KEY FK_62809DB04584665A
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_62809db08d9f6d38 ON order_items
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX order_id ON order_items (order_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_62809db04584665a ON order_items
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX product_id ON order_items (product_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items ADD CONSTRAINT FK_62809DB08D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items ADD CONSTRAINT FK_62809DB04584665A FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products DROP FOREIGN KEY FK_B3BA5A5A12469DE2
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products DROP FOREIGN KEY FK_B3BA5A5A5DC6FE57
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products CHANGE description description TEXT DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE updated_at updated_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_b3ba5a5a5dc6fe57 ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX subcategory_id ON products (subcategory_id)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX uniq_b3ba5a5af9038c4 ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX sku ON products (sku)
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_b3ba5a5a12469de2 ON products
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX category_id ON products (category_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products ADD CONSTRAINT FK_B3BA5A5A12469DE2 FOREIGN KEY (category_id) REFERENCES categories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE products ADD CONSTRAINT FK_B3BA5A5A5DC6FE57 FOREIGN KEY (subcategory_id) REFERENCES subcategories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images DROP FOREIGN KEY FK_8263FFCE4584665A
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images ADD image_url VARCHAR(255) NOT NULL, DROP image_on, DROP image_off
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_8263ffce4584665a ON product_images
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX product_id ON product_images (product_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE product_images ADD CONSTRAINT FK_8263FFCE4584665A FOREIGN KEY (product_id) REFERENCES products (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE spotlight_articles DROP is_featured, CHANGE content content TEXT NOT NULL, CHANGE publish_date publish_date DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX UNIQ_6562A1CB989D9B62 ON subcategories
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories DROP FOREIGN KEY FK_6562A1CB12469DE2
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories CHANGE category_id category_id INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX idx_6562a1cb12469de2 ON subcategories
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX category_id ON subcategories (category_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE subcategories ADD CONSTRAINT FK_6562A1CB12469DE2 FOREIGN KEY (category_id) REFERENCES categories (id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE users DROP phone, CHANGE email email VARCHAR(180) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX uniq_1483a5e9e7927c74 ON users
        SQL);
        $this->addSql(<<<'SQL'
            CREATE UNIQUE INDEX email ON users (email)
        SQL);
    }
}
