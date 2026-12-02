# 11 — SYSTEM ARCHITECTURE DIAGRAMS

---

## 1. Application Architecture

```mermaid
flowchart TD
    subgraph ENTRY["Entry Points"]
        IDX[index.php\nPublic landing + login UI]
    end

    subgraph PUBLIC["Public Pages (no auth required)"]
        PH[public/home.php]
        PS[public/signup.php]
        PFP[public/forgot-password.php]
        PCAT[public/categories.php]
        PPROD[public/products.php]
        PSHOP[public/shops.php]
        PPD[public/product-details.php]
        PRV[public/reviews.php]
        PSR[public/submit-review.php]
        PMB[public/manage-bidding.php]
        PMT[public/manage-trading.php]
        PABOUT[public/about.php]
        PCONTACT[public/contact.php]
        PPRIVACY[public/privacy.php]
        PTERMS[public/terms.php]
    end

    subgraph BUYER["Buyer Area (testing=true bypasses auth)"]
        BH[buyer/home.php]
        BSHOP[buyer/shops.php]
        BCAT[buyer/categories.php]
        BPD[buyer/product-details.php]
        BCART[buyer/cart.php]
        BCO[buyer/checkout.php]
        BORD[buyer/orders.php]
        BBD[buyer/bidding.php]
        BPB[buyer/place-bid.php]
        BMB[buyer/manage-bidding.php]
        BMYB[buyer/my-bids.php]
        BTD[buyer/trading.php]
        BMTO[buyer/make-trade-offer.php]
        BMYT[buyer/my-trades.php]
        BMTRD[buyer/manage-trading.php]
        BACC[buyer/account.php]
        BRV[buyer/reviews.php]
        BSR[buyer/submit-review.php]
    end

    subgraph SELLER["Seller Area (testing=true bypasses auth)"]
        SD[seller/dashboard.php]
        SP[seller/products.php]
        SPD[seller/product-details.php]
        SO[seller/orders.php]
        SBD[seller/bidding.php]
        SCB[seller/create-bidding.php]
        SMB[seller/manage-bids.php]
        SWB[seller/winning-bids.php]
        STD[seller/trading.php]
        SINV[seller/inventory.php]
        SACC[seller/account.php]
    end

    subgraph ADMIN["Admin Area (testing=true bypasses auth)"]
        AD[admin/dashboard.php]
        AU[admin/users.php]
        AP[admin/products.php]
        AO[admin/orders.php]
        ABD[admin/bidding.php]
        ATD[admin/trading.php]
        ARV[admin/reviews.php]
        ARR[admin/reports.php]
    end

    subgraph INCLUDES["Shared Includes"]
        CFG[includes/config.php\nurl() BASE_URL helper]
        MKD[includes/marketplace-data.php\nHardcoded bid/trade arrays]
        BHD[includes/buyer-header.php\nNav + cart.js]
        BFT[includes/buyer-footer.php]
        ALY[includes/admin-layout.php\nAdmin shell]
        ALE[includes/admin-layout-end.php]
        SFT[includes/seller-footer.php]
        PUBPROD[public/products.php\n$products array]
    end

    IDX --> PUBLIC
    IDX -.->|intended auth gate| BUYER
    IDX -.->|intended auth gate| SELLER
    IDX -.->|intended auth gate| ADMIN

    BUYER --> BHD
    BUYER --> CFG
    BUYER --> PUBPROD
    BUYER --> MKD

    SELLER --> CFG
    SELLER --> PUBPROD
    SELLER --> MKD
    SELLER --> SFT

    ADMIN --> CFG
    ADMIN --> MKD
    ADMIN --> ALY
    ADMIN --> ALE
```

---

## 2. Authentication Flow

```mermaid
flowchart TD
    U[User visits any page] --> CHKTEST{testing = true\nin target file?}

    CHKTEST -->|YES — currently ALL pages| ACCESS[Full page access granted\nNo identity check]
    CHKTEST -->|NO — currently no pages| REDIR[Redirect to index.php]

    REDIR --> IDX[index.php\nLogin form displayed]
    IDX --> POST{POST submitted?}
    POST -->|No| SHOW[Show login + signup links]
    POST -->|Yes| VALIDATE{Validate credentials}
    VALIDATE -->|No DB exists| FAIL[❌ No backend — cannot validate]

    subgraph INTENDED["Intended Flow (not yet implemented)"]
        LOGIN[Check credentials against DB]
        ROLE{User role?}
        LOGIN --> ROLE
        ROLE -->|buyer| BHOME[buyer/home.php]
        ROLE -->|seller| SDASH[seller/dashboard.php]
        ROLE -->|admin| ADASH[admin/dashboard.php]
    end

    VALIDATE -.->|future| LOGIN

    style FAIL fill:#fbeaea,stroke:#c9302c
    style ACCESS fill:#fdf3dc,stroke:#b8860b
    style INTENDED fill:#e6f2ec,stroke:#2e8b57
```

> **Key finding:** The auth flow is entirely non-functional. The `$testing = true` bypass is active in every protected page. No session, no role check, no credential validation exists.

---

## 3. Page Dependency Graph

```mermaid
flowchart LR
    subgraph CORE["Core Includes"]
        CFG[config.php]
        PUBPROD[public/products.php]
        MKD[marketplace-data.php]
        BHD[buyer-header.php]
        BFT[buyer-footer.php]
        ALY[admin-layout.php]
        ALE[admin-layout-end.php]
        SFT[seller-footer.php]
        SOCIAL[social-media-links.php]
    end

    CFG --> PUBPROD
    MKD --> PUBPROD
    BHD --> CARTJS[cart.js]
    BFT --> SOCIAL
    ALY --> SOCIAL
    ALE --> SOCIAL

    subgraph BUYER_GROUP["Buyer Pages"]
        BCART[cart.php] --> CFG
        BCART --> PUBPROD
        BCART --> BHD
        BCART --> BFT
        BBD[bidding.php] --> CFG
        BBD --> MKD
        BBD --> BHD
        BBD --> BFT
        BORD[orders.php] --> CFG
        BORD --> BHD
        BORD --> BFT
        BTD[trading.php] --> CFG
        BTD --> MKD
        BTD --> BHD
        BTD --> BFT
        OTHER_BUYER[... other buyer pages] --> CFG
        OTHER_BUYER --> BHD
        OTHER_BUYER --> BFT
    end

    subgraph SELLER_GROUP["Seller Pages"]
        SD[dashboard.php] --> CFG
        SD --> PUBPROD
        SD --> SFT
        SP[products.php] --> CFG
        SP --> PUBPROD
        SP --> SFT
        SBD[bidding.php] --> CFG
        SBD --> MKD
        SBD --> SFT
        OTHER_SELLER[... other seller pages] --> CFG
        OTHER_SELLER --> SFT
    end

    subgraph ADMIN_GROUP["Admin Pages"]
        AD[dashboard.php] --> CFG
        AD --> ALY
        AD --> ALE
        ABD[bidding.php] --> CFG
        ABD --> MKD
        ABD --> ALY
        ABD --> ALE
        ATD[trading.php] --> CFG
        ATD --> MKD
        ATD --> ALY
        ATD --> ALE
        OTHER_ADMIN[... other admin pages] --> CFG
        OTHER_ADMIN --> ALY
        OTHER_ADMIN --> ALE
    end
```

---

## 4. Data Flow Diagram

```mermaid
flowchart TD
    subgraph DATASOURCES["Current Data Sources"]
        PHPARRAY[public/products.php\n$products PHP array\n15 products hardcoded]
        MKTDATA[marketplace-data.php\nHardcoded bids, trades,\nauctions, offer arrays]
        LOCALSTORAGE[Browser localStorage\ntechhubBuyerCartV1]
        HARDCODED[Inline PHP arrays\nOrders, users, reviews\nper-page]
    end

    subgraph BUYER_FLOW["Buyer Data Flow"]
        B_BROWSE[Browse products] --> PHPARRAY
        B_CART[Add to cart] --> LOCALSTORAGE
        B_CHECKOUT[Checkout] -->|❌ BLOCKED| NOBACKEND1[No backend]
        B_ORDERS[View orders] --> HARDCODED
        B_BID[Place bid] -->|❌ NOT SAVED| MKTDATA
        B_TRADE[Make trade offer] -->|❌ NOT SAVED| MKTDATA
        B_REVIEW[Submit review] -->|❌ NOT SAVED| NOBACKEND2[No backend]
    end

    subgraph SELLER_FLOW["Seller Data Flow"]
        S_PRODUCTS[View products] --> PHPARRAY
        S_INVENTORY[Update stock] -->|❌ NOT SAVED| PHPARRAY
        S_ORDERS[View orders] --> HARDCODED
        S_ORDERS2[Update order status] -->|❌ NOT SAVED| HARDCODED
        S_AUCTION[Create auction] -->|❌ NOT SAVED| NOBACKEND3[No backend]
        S_TRADES[Accept/reject trade] -->|❌ NOT SAVED| MKTDATA
    end

    subgraph ADMIN_FLOW["Admin Data Flow"]
        A_DASH[Dashboard KPIs] --> HARDCODED
        A_USERS[Manage users] --> HARDCODED
        A_PRODUCTS[Moderate products] --> HARDCODED
        A_ORDERS[Manage orders] --> HARDCODED
        A_BIDDING[Manage auctions] --> MKTDATA
        A_TRADING[Manage trades] --> MKTDATA
        A_REVIEWS[Moderate reviews] --> HARDCODED
        A_REPORTS[View reports] --> HARDCODED
    end

    DB[(MySQL Database\n❌ DOES NOT EXIST)] -.->|future connection| BUYER_FLOW
    DB -.->|future connection| SELLER_FLOW
    DB -.->|future connection| ADMIN_FLOW

    style NOBACKEND1 fill:#fbeaea,stroke:#c9302c
    style NOBACKEND2 fill:#fbeaea,stroke:#c9302c
    style NOBACKEND3 fill:#fbeaea,stroke:#c9302c
    style DB fill:#fdf3dc,stroke:#b8860b
```

> **Legend:**
> - ❌ = operation runs but data is not saved
> - Dashed arrows = future connections that do not yet exist
> - All "Not saved" operations return user-visible placeholder messages confirming they are unavailable

---

## Architecture Summary

| Connection | Status |
|-----------|--------|
| Public → Buyer | UI links exist, no auth gate |
| Public → Seller | No direct UI links |
| Public → Admin | No links |
| Buyer → Seller | No shared data or cross-links |
| Buyer → Admin | No shared data or cross-links |
| Seller → Admin | Seller auction data appears in admin via shared `marketplace-data.php` arrays |
| Any area → Database | Does not exist |
| Auth → Session | Does not exist |
| Cart → Server | Does not exist (localStorage only) |
