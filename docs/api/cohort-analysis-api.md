# Cohort 客户分析 API 文档

## 接口信息

**请求方式：** `GET`  
**接口地址：** `/api/woocommerce/customers/cohortCustomer`

## 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `site_id` | int | 否 | 站点 ID，未传则取账号绑定的站点 |
| `start_date` | string | 否 | Cohort 选人开始日期，格式：`Y-m-d`，默认上个月 1 号 |
| `end_date` | string | 否 | Cohort 选人结束日期，格式：`Y-m-d`，默认上个月最后一天 |
| `display_start_date` | string | 否 | 留存展示起始月份（取该月第一天），默认 `end_date` 的下一个月 |
| `display_end_date` | string | 否 | 留存展示结束月份（取该月最后一天），默认当前月 |

**说明：** Cohort 区间用于“确定首购月份”，留存统计会使用这些客户的 **所有历史订单**。

## 请求示例

```text
GET /api/woocommerce/customers/cohortCustomer?site_id=6&start_date=2025-09-01&end_date=2025-09-30
```

## 响应示例

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "summary": {
      "total_customers": 153,
      "analyzed_customers": 87,
      "period_start": "2025-09-01",
      "period_end": "2025-09-30",
      "total_cohorts": 1,
      "max_periods": 4
    },
    "cohort_table": [
      {
        "cohort_period": "2025-09-01",
        "cohort_label": "2025年09月",
        "total_customers": 87,
        "retention_rates": [
          { "period_key": "2025-10-01", "retention_rate": 38.5 },
          { "period_key": "2025-11-01", "retention_rate": 25.0 },
          { "period_key": "2025-12-01", "retention_rate": 12.4 }
        ]
      }
    ],
    "retention_rates": [
      {
        "period_key": "2025-10-01",
        "avg_retention_rate": 38.5,
        "cohort_count": 1
      },
      {
        "period_key": "2025-11-01",
        "avg_retention_rate": 25.0,
        "cohort_count": 1
      },
      {
        "period_key": "2025-12-01",
        "avg_retention_rate": 12.4,
        "cohort_count": 1
      }
    ],
    "cohort_summary": [
      {
        "cohort_period": "2025-09-01",
        "cohort_label": "2025年09月",
        "total_customers": 87,
        "total_revenue": 12345.67,
        "total_orders": 156,
        "avg_revenue_per_customer": 141.32,
        "avg_orders_per_customer": 1.8
      }
    ]
  },
  "timestamp": 1763450000
}
```

## 字段说明

### summary

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `total_customers` | int | 站点内总客户数（供参考） |
| `analyzed_customers` | int | 落入 Cohort 区间并参与分析的客户数 |
| `period_start` | string | Cohort 选人起始日期 |
| `period_end` | string | Cohort 选人结束日期 |
| `total_cohorts` | int | Cohort 分组数（按首购月份划分） |
| `max_periods` | int | 展示的留存周期数（按月） |

### cohort_table

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `cohort_period` | string | Cohort 月份（格式：`Y-m-01`） |
| `cohort_label` | string | Cohort 中文标签（例：2025年09月） |
| `total_customers` | int | 该 Cohort 首购客户数量 |
| `retention_rates` | array | 每个月的留存率列表，按顺序排列 |

`retention_rates` 子项：

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `period_key` | string | 留存月份（`Y-m-01`） |
| `retention_rate` | float | 当月留存率（%），基于 Cohort 初始人数 |
| `active_customers` | int | 当月仍有下单的客户数 |

### retention_rates

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `period_key` | string | 留存月份（`Y-m-01`） |
| `avg_retention_rate` | float | 该月份跨 Cohort 的平均留存率（%） |
| `cohort_count` | int | 参与计算的 Cohort 数 |
| `active_customers` | int | 该月份累计活跃客户数（所有 Cohort 相加） |

### cohort_summary

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `cohort_period` | string | Cohort 月份（`Y-m-01`） |
| `cohort_label` | string | Cohort 标签 |
| `total_customers` | int | Cohort 客户数 |
| `total_revenue` | float | Cohort 全周期累计营收 |
| `total_orders` | int | Cohort 全周期累计订单数 |
| `avg_revenue_per_customer` | float | 人均营收 |
| `avg_orders_per_customer` | float | 人均订单数 |

## 说明

- Cohort 依据首购时间所属的月份划分。
- 留存率只统计在对应月份下单的客户，未下单的视为流失。
- 展示周期默认从 Cohort 结束后的下一个月开始，直到 `display_end_date`（或当前月）。
- 可通过 `display_start_date` / `display_end_date` 控制留存展示窗口，但 Cohort 选人区间仍由 `start_date` / `end_date` 决定。
