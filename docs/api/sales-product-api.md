# 商品销售分析接口文档

## 一、商品销售分析（商品中心）

### 基本信息
- **接口地址**: `GET /api/woocommerce/reports/salesProduct`
- **请求方式**: `GET`
- **示例**: `http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?zoom=year`

### 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `site_id` | integer | 否 | 站点ID |
| `start_date` | string | 否 | 开始日期，格式：YYYY-MM-DD |
| `end_date` | string | 否 | 结束日期，格式：YYYY-MM-DD |
| `zoom` | string | 默认传递today | 快捷时间：today/yesterday/week/month/year |
| `page` | integer | 否 | 页码，默认1 |
| `limit` | integer | 否 | 每页条数，默认20 |
| `order_status` | string/array | 否 | 订单状态筛选 |
| `billing_country` | string/array | 否 | 账单国家筛选 |
| `created_via` | string/array | 否 | 创建方式筛选 |
| `source_type` | string/array | 否 | 来源类型筛选 |
| `utm_source` | string/array | 否 | UTM来源筛选 |

**说明**：
- `zoom` 优先级高于 `start_date/end_date`
- 所有筛选参数支持单个值或数组

### 响应示例

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "current_page": 1,
    "per_page": 20,
    "total": 100,
    "last_page": 5,
    "from": 1,
    "to": 20,
    "list": [
      {
        "id": 123,
        "site_id": 2,
        "name": "Product Name",
        "sku": "SKU-001",
        "type": "variable",
        "parent_id": 0,
        "daily_views": 1000,
        "order_count": 50,
        "product_quantity": 200,
        "product_total": 5000.00,
        "variations": [
          {
            "id": 351911,
            "parent_id": 123,
            "name": "Blue",
            "sku": "TEO-BL_6974203040757_1",
            "price": "29.99",
            "stock_quantity": null,
            "status": "publish",
            "order_count": 69,
            "product_quantity": 72,
            "product_total": 2117.30
          }
        ]
      }
    ]
  }
}
```

---

## 二、商品销售汇总（汇总统计）

### 基本信息
- **接口地址**: `GET /api/woocommerce/reports/salesProductSummary`
- **请求方式**: `GET`
- **示例**: `http://127.0.0.1:8080/api/woocommerce/reports/salesProductSummary?zoom=today`

### 请求参数

参数：同上

**说明**：
- 默认携带 `zoom=today`
- `zoom` 优先级高于 `start_date/end_date`
- 该接口会合并相同SKU的主体商品，并累加简单商品和捆绑包的销量

### 响应示例

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "current_page": 1,
    "per_page": 20,
    "total": 80,
    "last_page": 4,
    "from": 1,
    "to": 20,
    "list": [
      {
        "id": 123,
        "site_id": 2,
        "name": "Product Name",
        "sku": "SKU-001",
        "type": "variable",
        "parent_id": 0,
        "daily_views": 1000,
        "order_count": 50,
        "product_quantity": 300,
        "product_total": 6000.00,
        "variations": [
          {
            "id": 351911,
            "parent_id": 123,
            "name": "Blue",
            "sku": "TEO-BL_6974203040757_1",
            "price": "29.99",
            "stock_quantity": null,
            "status": "publish",
            "order_count": 69,
            "product_quantity": 72,
            "product_total": 2117.30
          }
        ]
      }
    ]
  }
}
```

---

## 接口区别

| 特性 | 商品销售分析 | 商品销售汇总 |
|------|-------------|-------------|
| **商品显示** | 每个商品单独显示 | 合并相同SKU的商品 |
| **数据合并** | 不合并 | 合并主体商品，累加简单商品和捆绑包销量 |
| **适用场景** | 商品中心，查看每个商品的独立数据 | 汇总统计，查看合并后的总销量 |

