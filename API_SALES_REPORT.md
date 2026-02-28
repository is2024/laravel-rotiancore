# Sales Report API Documentation

## Overview
API endpoints untuk mendapatkan laporan penjualan (sales report) dengan detail product sales termasuk qty, unit price, total, dan profit.

## Endpoints

### 1. Daily Sales Report
**POST** `/api/get-daily-sales-report`

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "business_id": 1,
    "date": "2025-02-02"
}
```

**Response Success:**
```json
{
    "status": "success",
    "date": "2025-02-02",
    "totalRecipts": 15,
    "totalSales": 1250000.00,
    "averageSales": 83333.33,
    "sales": [...],
    "totalCost": 750000.00,
    "totalPrice": 1250000.00,
    "totalProfit": 500000.00,
    "productSales": [
        {
            "product_id": 1,
            "product_name": "Coffee Americano",
            "product_sku": "CF001",
            "qty": 25,
            "unit_price": 25000.00,
            "total": 625000.00,
            "cost": 375000.00,
            "profit": 250000.00,
            "profit_margin": 40.00
        }
    ]
}
```

### 2. Weekly Sales Report
**POST** `/api/get-weekly-sales-report`

**Request Body:**
```json
{
    "business_id": 1,
    "start_date": "2025-02-01",
    "end_date": "2025-02-07"
}
```

**Response Success:**
```json
{
    "status": "success",
    "start_date": "2025-02-01",
    "end_date": "2025-02-07",
    "totalRecipts": 105,
    "totalSales": 8750000.00,
    "averageSales": 83333.33,
    "dailyBreakdown": [
        {
            "date": "2025-02-01",
            "receipts": 15,
            "total_sales": 1250000.00,
            "average_sales": 83333.33
        }
    ],
    "productSales": [...]
}
```

### 3. Monthly Sales Report
**POST** `/api/get-monthly-sales-report`

**Request Body:**
```json
{
    "business_id": 1,
    "month": 2,
    "year": 2025
}
```

**Response Success:**
```json
{
    "status": "success",
    "month": 2,
    "year": 2025,
    "totalRecipts": 450,
    "totalSales": 37500000.00,
    "averageSales": 83333.33,
    "dailyBreakdown": [...],
    "productSales": [...]
}
```

## Product Sales Data Structure

Setiap item dalam `productSales` array memiliki struktur:

```json
{
    "product_id": 1,
    "product_name": "Product Name",
    "product_sku": "SKU001",
    "qty": 25,                    // Total quantity sold
    "unit_price": 25000.00,       // Average price per unit
    "total": 625000.00,           // Total sales amount
    "cost": 375000.00,            // Total cost
    "profit": 250000.00,          // Total profit
    "profit_margin": 40.00        // Profit margin percentage
}
```

## Error Responses

### Validation Error (422)
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "business_id": ["The business id field is required."],
        "date": ["The date field is required."]
    }
}
```

### No Data Found (404)
```json
{
    "message": "No outlets found for this business",
    "data": []
}
```

### No Sales Data (200)
```json
{
    "date": "2025-02-02",
    "totalRecipts": 0,
    "totalSales": 0,
    "averageSales": 0,
    "sales": [],
    "totalCost": 0,
    "totalPrice": 0,
    "totalProfit": 0,
    "productSales": []
}
```

## Key Features

1. **Accurate Pricing**: Menggunakan harga aktual dari transaksi (`order_items.total`) bukan harga current produk
2. **Data Validation**: Validasi input parameter untuk memastikan data yang benar
3. **Error Handling**: Handling untuk kasus tidak ada outlet atau tidak ada data penjualan
4. **Performance Optimization**: Eager loading untuk menghindari N+1 query problem
5. **Comprehensive Data**: Termasuk profit margin dan breakdown detail
6. **Sorted Results**: Product sales diurutkan berdasarkan total penjualan (tertinggi ke terendah)

## Usage Tips

1. Pastikan `business_id` valid dan user memiliki akses ke business tersebut
2. Format tanggal harus `Y-m-d` (contoh: 2025-02-02)
3. Untuk weekly report, `end_date` harus >= `start_date`
4. Data product sales sudah difilter untuk menghilangkan produk yang tidak valid
5. Semua nilai monetary sudah dibulatkan ke 2 desimal
