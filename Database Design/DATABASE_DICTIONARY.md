# Marketing System Database Dictionary

| Property | Value |
|---|---|
| Database | `marketing_system` |
| Database server | MariaDB 10.4.32 / MySQL-compatible |
| Storage engine | InnoDB |
| Character set/collation | utf8mb4 / utf8mb4_general_ci |
**Source:** `.vs/data/marketing_system.sql`

## Table Summary

| Table | Purpose | Primary key |
|---|---|---|
| `customer_table` | Stores customer and administrator accounts | `id` |
| `product_table` | Stores products, prices, stock, and images | `prod_id` |
| `cart_master` | Represents one shopping cart header | `cart_id` |
| `cart_details` | Stores products and quantities in each cart | `c_id` |
| `purchase_master` | Represents one purchase header | `purchase_id` |
| `purchase_details` | Stores purchased products and payment/order status | `p_id` |

## Relationships

The dump does not declare foreign-key constraints. Relationships are maintained by application queries and use the following identifiers:

```text
customer_table.id
  |-- cart_master.id
  |-- purchase_master.id

cart_master.cart_id
  |-- cart_details.cart_id

product_table.prod_id
  |-- cart_details.prod_id
  |-- purchase_details.prod_id

purchase_master.purchase_id
  |-- purchase_details.purchase_id
```

## `customer_table`

Stores registered users and their account role and approval state.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `id` | INT(10) | No | None | Primary key | Unique customer/account identifier |
| `f_name` | VARCHAR(255) | No | None |  | First name |
| `l_name` | VARCHAR(255) | No | None |  | Last name |
| `mi` | VARCHAR(1) | No | None |  | Middle initial |
| `email` | VARCHAR(255) | No | None |  | Email address |
| `role` | VARCHAR(100) | No | None | `customer`, `admin` | Account role used for authorization |
| `username` | VARCHAR(255) | No | None |  | Login username |
| `password` | VARCHAR(255) | No | None |  | Stored account password |
| `status` | VARCHAR(100) | No | None | `Approved`, `Suspended`, empty/pending | Account approval or suspension status |

**Application notes**

- `index.php` permits login only when `status = 'Approved'`.
- `manage_user.php` identifies users awaiting approval with an empty status or a status other than `Approved`.
- `approval.php` changes the status to `Approved`.
- The application currently stores passwords in plain text. This should be changed to password hashing before production use.

## `product_table`

Stores the catalog and available stock.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `prod_id` | INT(11) | No | None | Primary key | Unique product identifier |
| `prod_name` | VARCHAR(255) | No | None |  | Product name |
| `description` | VARCHAR(255) | No | None |  | Product description |
| `price` | FLOAT | No | None |  | Unit price |
| `quantity` | INT(11) | No | None |  | Available stock quantity |
| `image` | VARCHAR(255) | No | None |  | Product image filename |

**Application notes**

- `quantity` is decreased during checkout when stock is sufficient.
- The application should treat the value as non-negative inventory.
- The `images/` directory is used for product images.

## `cart_master`

Stores the header for a customer's shopping cart.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `cart_id` | INT(12) | No | None | Primary key, AUTO_INCREMENT starting at 10005 | Unique cart identifier |
| `cdate` | DATE | No | None |  | Date the cart was created |
| `id` | INT(11) | No | None | Logical foreign key to `customer_table.id` | Owner of the cart |

**Application notes**

- A customer can have one or more cart master rows over time.
- Empty carts are deleted after checkout.

## `cart_details`

Stores product lines belonging to a cart.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `c_id` | INT(12) | No | None | Primary key, AUTO_INCREMENT, AUTO_INCREMENT=34 | Unique cart-detail identifier |
| `cart_id` | INT(12) | No | None | Logical foreign key to `cart_master.cart_id` | Cart that contains the product |
| `prod_id` | INT(12) | No | None | Logical foreign key to `product_table.prod_id` | Product in the cart |
| `cqty` | INT(12) | No | None |  | Quantity in the cart |

**Application notes**

- Adding the same product to the same cart increments `cqty`.
- Checkout removes the product row from `cart_details` and decrements product stock.

## `purchase_master`

Stores the header for a purchase.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `purchase_id` | INT(12) | No | None | Primary key | Unique purchase identifier |
| `pdate` | DATE | No | None |  | Purchase date |
| `id` | INT(10) | No | None | Logical foreign key to `customer_table.id` | Customer who made the purchase |

**Application notes**

- `purchase_id` is generated when the first purchase detail for a checkout is inserted.
- One purchase master row can contain multiple product rows in `purchase_details`.

## `purchase_details`

Stores individual purchased products and their payment and fulfillment states.

| Column | Type | Null | Default | Constraints / values | Description |
|---|---|---:|---|---|---|
| `p_id` | INT(12) | No | None | Primary key | Unique purchase-detail identifier |
| `purchase_id` | INT(12) | No | None | Logical foreign key to `purchase_master.purchase_id` | Purchase that owns the product line |
| `prod_id` | INT(10) | No | None | Logical foreign key to `product_table.prod_id` | Purchased product |
| `pqty` | INT(10) | No | None |  | Purchased quantity |
| `payment_method` | VARCHAR(50) | No | `''` | `GCash`, `PayMaya`, `MariBank`, `Bank Transfer`, `Other Bank`, `Other E-Wallet` | Selected payment method |
| `payment_proof` | VARCHAR(255) | No | `''` |  | Path to uploaded proof of payment |
| `payment_status` | VARCHAR(100) | No | `Pending` | `Pending` | Payment review state |
| `purchase_status` | VARCHAR(30) | No | `Pending` | `Pending`, `Approved`, `Declined` | Fulfillment/purchase review state |

**Application notes**

- Checkout creates each product as a separate `purchase_details` row under the same `purchase_id`.
- Purchase statuses are reviewed in `manage_purchases.php`.
- `update_purchase_status.php` updates pending detail rows only.
- The `payment_status` and `purchase_status` columns are updated together by the purchase-review workflow.
- Uploaded proofs are stored under `payment_proofs/`.

## Typical Data Flow

```text
customer_table
    creates cart_master
        contains cart_details
            references product_table

customer_table
    creates purchase_master
        contains purchase_details
            references product_table
```

## Database Integrity Recommendations

The current SQL dump has primary keys but no declared foreign keys or indexes on logical relationship columns. For stronger integrity, a future migration could:

- Add foreign keys for `cart_master.id`, `cart_details.cart_id`, `cart_details.prod_id`, `purchase_master.id`, `purchase_details.purchase_id`, and `purchase_details.prod_id`.
- Add indexes to relationship columns that are frequently joined.
- Add `UNIQUE` constraints where required, such as a username or email constraint.
- Constrain status columns with `ENUM` or lookup tables.
- Hash stored passwords.
- Add checks that quantities and prices cannot be negative.
