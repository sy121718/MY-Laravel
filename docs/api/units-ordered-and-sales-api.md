# 商品销售数量和销售额分析接口文档

## 一、商品销售数量分析（Units Ordered）

### 基本信息
- **接口地址**: `GET /api/woocommerce/reports/unitsOrdered`
- **请求方式**: `GET`
- **示例**: `http://127.0.0.1:8080/api/woocommerce/reports/unitsOrdered?zoom=month`

### 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `site_id` | integer | 否 | 站点ID |
| `start_date` | string | 否 | 开始日期，格式：YYYY-MM-DD |
| `end_date` | string | 否 | 结束日期，格式：YYYY-MM-DD |
| `group_by` | string | 否 | 分组方式：day/week/month（默认day） |
| `zoom` | string | 否 | 快捷时间：7D/1M/3M/6M/1Y/2Y |
| `order_status` | string/array | 否 | 订单状态筛选，如：'completed' 或 ['completed', 'processing']（默认：['completed', 'processing', 'on-hold']） |
| `billing_country` | string/array | 否 | 账单国家筛选，如：'US' 或 ['US', 'GB'] |
| `created_via` | string/array | 否 | 创建方式筛选，如：'checkout' 或 ['checkout', 'admin'] |
| `source_type` | string/array | 否 | 来源类型筛选，如：'utm' 或 ['utm', 'typein', 'referral'] |
| `utm_source` | string/array | 否 | UTM来源筛选，如：'ig' 或 ['ig', 'fb', 'google'] |

**说明**：
- `zoom` 优先级高于 `start_date/end_date`
- 所有筛选参数支持单个值或数组
- 当 `group_by=day` 且时间范围为一天时，自动按小时分组

### 响应示例

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "trend_data": [
      {
        "period": "2025-07-12",
        "total_order_items": 2,
        "units_ordered": 2,
        "ordered_product_sales": 69.98,
        "avg_units_per_order_item": 1,
        "avg_sales_per_order_item": 34.99
      },
      {
        "period": "2025-07-13",
        "total_order_items": 5,
        "units_ordered": 8,
        "ordered_product_sales": 150.50,
        "avg_units_per_order_item": 1.6,
        "avg_sales_per_order_item": 30.10
      }
    ],
    "summary": {
      "total_order_items": 181,
      "units_ordered": 186,
      "ordered_product_sales": 4004.38,
      "avg_units_per_order_item": 1.03,
      "avg_sales_per_order_item": 22.12
    }
  }
}
```

### 响应字段说明

#### trend_data（趋势数据）
每个时间段的数据：
- `period`: 时间段标签（日期或小时，如 "2025-07-12" 或 "12 AM"）
- `total_order_items`: 该时间段的订单数
- `units_ordered`: 该时间段的商品销售数量
- `ordered_product_sales`: 该时间段的商品销售额
- `avg_units_per_order_item`: 该时间段平均每个订单行的单位数
- `avg_sales_per_order_item`: 该时间段平均每个订单行的销售额

#### summary（汇总数据）
所有订单和商品的总体汇总：
- `total_order_items`: 总订单行数
- `units_ordered`: 共卖出商品数量
- `ordered_product_sales`: 共卖出商品销售额
- `avg_units_per_order_item`: 平均每个订单行的单位数
- `avg_sales_per_order_item`: 平均每个订单行的销售额

---

## 二、商品销售额分析（Ordered Product Sales）

### 基本信息
- **接口地址**: `GET /api/woocommerce/reports/orderedProductSales`
- **请求方式**: `GET`
- **示例**: `http://127.0.0.1:8080/api/woocommerce/reports/orderedProductSales?zoom=month`

### 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `site_id` | integer | 否 | 站点ID |
| `start_date` | string | 否 | 开始日期，格式：YYYY-MM-DD |
| `end_date` | string | 否 | 结束日期，格式：YYYY-MM-DD |
| `group_by` | string | 否 | 分组方式：day/week/month（默认day） |
| `zoom` | string | 否 | 快捷时间：7D/1M/3M/6M/1Y/2Y |
| `order_status` | string/array | 否 | 订单状态筛选，如：'completed' 或 ['completed', 'processing']（默认：['completed', 'processing', 'on-hold']） |
| `billing_country` | string/array | 否 | 账单国家筛选，如：'US' 或 ['US', 'GB'] |
| `created_via` | string/array | 否 | 创建方式筛选，如：'checkout' 或 ['checkout', 'admin'] |
| `source_type` | string/array | 否 | 来源类型筛选，如：'utm' 或 ['utm', 'typein', 'referral'] |
| `utm_source` | string/array | 否 | UTM来源筛选，如：'ig' 或 ['ig', 'fb', 'google'] |

**说明**：
- `zoom` 优先级高于 `start_date/end_date`
- 所有筛选参数支持单个值或数组
- 当 `group_by=day` 且时间范围为一天时，自动按小时分组

### 响应示例

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "trend_data": [
      {
        "period": "2025-07-12",
        "ordered_product_sales": 69.98,
        "order_count": 1,
        "avg_order_value": 69.98,
        "total_order_items": 2,
        "avg_sales_per_order_item": 34.99
      },
      {
        "period": "2025-07-13",
        "ordered_product_sales": 150.50,
        "order_count": 2,
        "avg_order_value": 75.25,
        "total_order_items": 5,
        "avg_sales_per_order_item": 30.10
      }
    ],
    "summary": {
      "ordered_product_sales": 4004.38,
      "order_count": 50,
      "avg_order_value": 80.09,
      "total_order_items": 181,
      "avg_sales_per_order_item": 22.12
    }
  }
}
```

### 响应字段说明

#### trend_data（趋势数据）
每个时间段的数据：
- `period`: 时间段标签（日期或小时，如 "2025-07-12" 或 "12 AM"）
- `ordered_product_sales`: 该时间段的商品销售额
- `order_count`: 该时间段的订单数量
- `avg_order_value`: 该时间段的平均订单价值
- `total_order_items`: 该时间段的订单行数
- `avg_sales_per_order_item`: 该时间段平均每个订单行的销售额

#### summary（汇总数据）
所有订单和商品的总体汇总：
- `ordered_product_sales`: 订购产品销售额
- `order_count`: 订单数量
- `avg_order_value`: 平均订单价值
- `total_order_items`: 总订单行数
- `avg_sales_per_order_item`: 平均每个订单行的销售额

---

## 接口区别

| 特性 | 商品销售数量分析 | 商品销售额分析 |
|------|----------------|---------------|
| **主要指标** | 商品销售数量（units_ordered） | 商品销售额（ordered_product_sales） |
| **汇总字段** | total_order_items, units_ordered, ordered_product_sales, avg_units_per_order_item, avg_sales_per_order_item | ordered_product_sales, order_count, avg_order_value, total_order_items, avg_sales_per_order_item |
| **适用场景** | 关注商品销售数量趋势 | 关注商品销售额趋势 |

---

## 注意事项

1. **时间分组规则**：
   - 当 `group_by=day` 且时间范围 ≤ 1天时，自动按小时分组，`period` 显示为 "12 AM", "2 PM" 等格式
   - 其他情况按天/周/月分组，`period` 显示为日期格式

2. **筛选参数**：
   - 所有筛选参数都是可选的
   - 如果未指定 `order_status`，默认筛选状态为：`['completed', 'processing', 'on-hold']`
   - 筛选参数支持单个值或数组，如：`order_status=completed` 或 `order_status[]=completed&order_status[]=processing`

3. **数据范围**：
   - `trend_data`: 按时间段分组的数据，用于图表展示
   - `summary`: 所有符合筛选条件的订单和商品的总体汇总，用于卡片展示

