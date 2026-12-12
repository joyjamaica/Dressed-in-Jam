# Marketing System Database Design

## Conceptual Overview

The system uses six tables for account management, product catalog, shopping carts, and purchases.

```mermaid
flowchart LR
    CUSTOMER[Customer / User]
    CART[Shopping Cart]
    CART_ITEM[Cart Item]
    PRODUCT[Product]
    PURCHASE[Purchase]
    PURCHASE_ITEM[Purchased Item]

    CUSTOMER -->|owns| CART
    CUSTOMER -->|places| PURCHASE
    CART -->|contains| CART_ITEM
    CART_ITEM -->|references| PRODUCT
    PURCHASE -->|contains| PURCHASE_ITEM
    PURCHASE_ITEM -->|references| PRODUCT
```

## Entity-Relationship Design

The schema tables use two columns: **Key** identifies primary and foreign keys, and **Attributes** lists the column names without datatypes.

### `customer_table`

<table>
  <tr><th colspan="2">customer_table</th></tr>
  <tr><td>PK</td><td><u>id</u></td></tr>
  <tr><td></td><td>f_name</td></tr>
  <tr><td></td><td>l_name</td></tr>
  <tr><td></td><td>mi</td></tr>
  <tr><td></td><td>email</td></tr>
  <tr><td></td><td>role</td></tr>
  <tr><td></td><td>username</td></tr>
  <tr><td></td><td>password</td></tr>
  <tr><td></td><td>status</td></tr>
</table>

### `product_table`

<table>
  <tr><th colspan="2">product_table</th></tr>
  <tr><td>PK</td><td><u>prod_id</u></td></tr>
  <tr><td></td><td>prod_name</td></tr>
  <tr><td></td><td>description</td></tr>
  <tr><td></td><td>price</td></tr>
  <tr><td></td><td>quantity</td></tr>
  <tr><td></td><td>image</td></tr>
</table>

### `cart_master`

<table>
  <tr><th colspan="2">cart_master</th></tr>
  <tr><td>PK</td><td><u>cart_id</u></td></tr>
  <tr><td></td><td>cdate</td></tr>
  <tr><td>FK</td><td>id</td></tr>
</table>

### `cart_details`

<table>
  <tr><th colspan="2">cart_details</th></tr>
  <tr><td>PK</td><td><u>c_id</u></td></tr>
  <tr><td>FK</td><td>cart_id</td></tr>
  <tr><td>FK</td><td>prod_id</td></tr>
  <tr><td></td><td>cqty</td></tr>
</table>

### `purchase_master`

<table>
  <tr><th colspan="2">purchase_master</th></tr>
  <tr><td>PK</td><td><u>purchase_id</u></td></tr>
  <tr><td></td><td>pdate</td></tr>
  <tr><td>FK</td><td>id</td></tr>
</table>

### `purchase_details`

<table>
  <tr><th colspan="2">purchase_details</th></tr>
  <tr><td>PK</td><td><u>p_id</u></td></tr>
  <tr><td>FK</td><td>purchase_id</td></tr>
  <tr><td>FK</td><td>prod_id</td></tr>
  <tr><td></td><td>pqty</td></tr>
  <tr><td></td><td>payment_method</td></tr>
  <tr><td></td><td>payment_proof</td></tr>
  <tr><td></td><td>payment_status</td></tr>
  <tr><td></td><td>purchase_status</td></tr>
</table>

### Relationships

```mermaid
erDiagram
    CUSTOMER_TABLE ||--o{ CART_MASTER : owns
    CART_MASTER ||--o{ CART_DETAILS : contains
    PRODUCT_TABLE ||--o{ CART_DETAILS : is_added_as
    CUSTOMER_TABLE ||--o{ PURCHASE_MASTER : places
    PURCHASE_MASTER ||--o{ PURCHASE_DETAILS : contains
    PRODUCT_TABLE ||--o{ PURCHASE_DETAILS : is_purchased_as
```

## Cardinality

| Parent | Relationship | Child | Cardinality |
|---|---|---|---|
| `customer_table` | owns | `cart_master` | 1 customer to 0 or many carts |
| `cart_master` | contains | `cart_details` | 1 cart to 0 or many cart items |
| `product_table` | is included in | `cart_details` | 1 product to 0 or many cart items |
| `customer_table` | places | `purchase_master` | 1 customer to 0 or many purchases |
| `purchase_master` | contains | `purchase_details` | 1 purchase to 1 or many purchase items |
| `product_table` | is included in | `purchase_details` | 1 product to 0 or many purchase items |

## Logical Keys

### Primary Keys

| Table | Primary key |
|---|---|
| `customer_table` | `id` |
| `product_table` | `prod_id` |
| `cart_master` | `cart_id` |
| `cart_details` | `c_id` |
| `purchase_master` | `purchase_id` |
| `purchase_details` | `p_id` |

### Logical Foreign Keys

| Child table | Foreign key | Parent table | Parent key |
|---|---|---|---|
| `cart_master` | `id` | `customer_table` | `id` |
| `cart_details` | `cart_id` | `cart_master` | `cart_id` |
| `cart_details` | `prod_id` | `product_table` | `prod_id` |
| `purchase_master` | `id` | `customer_table` | `id` |
| `purchase_details` | `purchase_id` | `purchase_master` | `purchase_id` |
| `purchase_details` | `prod_id` | `product_table` | `prod_id` |

> The current SQL dump defines primary keys but does not declare these foreign-key constraints. The relationships are currently enforced only by application logic.

## Design Rules

1. A cart belongs to exactly one customer.
2. A cart detail belongs to exactly one cart.
3. A cart detail references exactly one product.
4. A purchase belongs to exactly one customer.
5. A purchase contains one or more purchase detail records.
6. A purchase detail references exactly one product.
7. Product quantity is updated only after a successful checkout or stock-validation operation.
8. Checkout removes purchased rows from `cart_details` and, when all rows are removed, deletes the empty cart.
9. Purchase and payment statuses start as `Pending`.
10. Administrator review changes purchase status to `Approved` or `Declined`.

## Recommended Physical Schema Improvements

Before deployment, consider the following schema constraints:

- Add actual `FOREIGN KEY` declarations for all logical relationships.
- Use `ON DELETE RESTRICT` for customer, cart, and product dependencies.
- Add indexes on foreign-key columns.
- Add a unique constraint to `customer_table.username` and consider a unique constraint for `customer_table.email`.
- Replace stored plain-text passwords with password hashes.
- Use `DECIMAL` instead of `FLOAT` for product prices.
- Use `UNSIGNED` integer columns for identifiers and quantities.
- Add check constraints for non-negative product and cart quantities.
- Use lookup tables or constrained status values instead of free-text status columns.
- Add cascade or cleanup rules explicitly rather than relying only on PHP checkout logic.

## Checkout Flow

```text
1. Customer selects products.
2. Application creates or finds a cart_master record.
3. Application creates or updates cart_details records.
4. Customer submits checkout and payment proof.
5. Application creates purchase_master.
6. Application creates purchase_details for every cart item.
7. Application reduces product_table.quantity.
8. Application deletes purchased cart_details records.
9. Application deletes cart_master records that have no remaining items.
10. Administrator reviews the purchase status.
```

## Formal Description and Discussion

The database is designed to support the core operations of an online clothing store: account management, product catalog maintenance, shopping-cart processing, and purchase review. It consists of six related tables: `customer_table`, `product_table`, `cart_master`, `cart_details`, `purchase_master`, and `purchase_details`. Customer and product information is stored separately from transaction records so that accounts and catalog items can be managed independently of individual shopping and purchasing activity.

The design uses a master-detail structure for both carts and purchases. `cart_master` stores the customer and date associated with a cart, while `cart_details` records the products and quantities in that cart. Similarly, `purchase_master` stores the customer and purchase date, while `purchase_details` records each purchased product, quantity, payment information, and status. This structure allows one cart or purchase to contain multiple product lines without repeating its header information. The product catalog is referenced by both cart and purchase detail records.

The relationships represent one-to-many associations. A customer may have zero or more carts and purchases; each cart or purchase belongs to one customer. A cart may contain zero or more cart-detail records, and a purchase contains one or more purchase-detail records. Each detail record refers to one product, while a product may appear in zero or more cart or purchase details. The primary keys uniquely identify records, and the matching identifier columns in related tables serve as logical foreign keys.

During checkout, the application creates a purchase header and a detail record for each cart item, reduces the corresponding product stock, removes purchased items from the cart, and removes cart headers that no longer contain items. Payment and purchase statuses begin as pending and can be reviewed by an administrator. This separation supports the application's transaction workflow and keeps cart activity distinct from completed purchase history.

The current SQL schema defines primary keys but does not declare foreign-key constraints. Consequently, referential integrity depends on application behavior; invalid or orphaned references are not prevented directly by the database. The schema would be more robust with declared foreign keys and indexes on relationship columns. Other recommended improvements include using a fixed-precision type for prices, constraining status values, enforcing non-negative quantities, and storing passwords as secure hashes rather than plain text.
