# WooCommerce客户数据分析系统需求文档

## 1. 系统概述

基于现有WooCommerce数据库结构，构建一个完整的客户数据分析系统，包含客户列表管理、多维度数据分析、可视化图表展示和个人客户画像等功能。

## 2. 功能模块设计

### 2.1 客户列表管理模块 ✅ (已有)

#### 功能描述
- 展示所有客户的基础信息列表****
- 支持多维度筛选和搜索
- 支持批量操作和数据导出

#### 核心功能
- 客户信息展示（ID、姓名、邮箱、状态、订单数、消费金额、国家、注册时间）
- 筛选功能（站点、国家、日期范围、客户状态、注册来源）
- 排序功能（按注册时间、消费金额、订单数排序）
- 分页和搜索
- 批量导出Excel

### 2.2 客户数据分析模块 🔄 (需要开发)

#### 功能描述
- 提供多维度的客户数据统计分析
- 支持时间范围筛选和对比分析
- 包含新增客户、回头客、留存率等核心指标

#### 核心功能
1. **新增客户分析** - 统计指定时间段内首次下单的客户
2. **回头客分析** - 统计老客户在指定时间段内的复购情况
3. **客户价值分析** - 计算平均客户价值、客户生命周期价值
4. **区间回头客占比** - 分析特定时间段内的客户复购率
5. **历史总回头客占比** - 全时间范围的客户复购分析
6. **RFM模型分析** - 基于最近购买、购买频率、消费金额的客户分群
7. **CLV分析** - 客户终身价值预测
8. **Cohort留存分析** - 按首购时间分组的留存率分析
9. **复购行为分析** - 不同用户群体的复购模式分析

### 2.3 数据可视化模块 🔄 (需要开发)

#### 功能描述
- 提供丰富的图表展示客户数据
- 支持图表交互和数据钻取
- 实时响应筛选条件变化

#### 核心功能
- 统计卡片展示关键指标
- 饼状图展示分布数据
- 折线图展示趋势数据
- 热力图展示Cohort分析
- 图表联动和交互筛选

### 2.4 客户详情画像模块 🔄 (需要开发)

#### 功能描述
- 展示单个客户的完整数据画像
- 提供个性化的营销建议
- 支持客户行为预测

#### 核心功能
- 客户基础信息展示
- 订单历史和趋势分析
- 商品偏好分析
- 个人留存轨迹
- 营销建议生成

## 3. 接口设计

### 3.1 客户列表相关接口 ✅ (已完成)

#### 3.1.1 客户列表查询 ✅ (已有)
```
GET /api/woocommerce/customers/list
```
**参数：**
- site_id: 站点ID
- country: 国家筛选
- start_date/end_date: 注册时间范围
- customer_status: 客户状态
- search: 搜索关键词
- page/per_page: 分页参数

#### 3.1.2 客户筛选选项 ✅ (已有)
```
GET /api/woocommerce/customers/filter-options
```
**返回：** 站点列表、国家列表、状态选项等

### 3.2 数据分析相关接口 🔄 (需要开发 - 8个)

#### 3.2.1 综合统计概览
```
GET /api/woocommerce/customers/analytics/overview
```
**返回：** 总客户数、新增客户、回头客、平均客户价值等关键指标

#### 3.2.2 新增客户统计
```
GET /api/woocommerce/customers/analytics/new-customers
```
**功能：** 指定时间段内的新增客户分析

#### 3.2.3 回头客统计
```
GET /api/woocommerce/customers/analytics/returning-customers
```
**功能：** 回头客数量、订单数、销售额统计

#### 3.2.4 客户价值分析
```
GET /api/woocommerce/customers/analytics/customer-value
```
**功能：** 平均订单价值、客户生命周期价值分析

#### 3.2.5 RFM模型分析
```
GET /api/woocommerce/customers/analytics/rfm
```
**功能：** RFM客户分群和各群体特征分析
**返回：** 包含图表可视化数据和统计数据

#### 3.2.6 CLV分析
```
GET /api/woocommerce/customers/analytics/clv
```
**功能：** 客户终身价值预测和分布

#### 3.2.7 Cohort留存分析
```
GET /api/woocommerce/customers/analytics/cohort
```
**功能：** 按首购时间分组的留存率分析
**返回：** 包含热力图数据和留存率统计

#### 3.2.8 复购行为分析
```
GET /api/woocommerce/customers/analytics/repurchase
```
**功能：** 不同用户群体的复购率和模式分析

### 3.3 图表数据相关接口 🔄 (整合后需要开发 - 2个)

#### 3.3.1 分布图表数据
```
GET /api/woocommerce/customers/charts/distribution
```
**返回：** 客户状态分布、国家分布、价值分段等饼状图数据

#### 3.3.2 趋势图表数据
```
GET /api/woocommerce/customers/charts/trends
```
**返回：** 新增客户趋势、回头客趋势、收入趋势等折线图数据

**整合说明：**
- **留存热力图数据** → 整合到 `3.2.7 Cohort留存分析` 接口
- **RFM分群图表数据** → 整合到 `3.2.5 RFM模型分析` 接口

### 3.4 客户详情相关接口 🔄 (整合后需要开发 - 5个)

#### 3.4.1 客户基础信息和关键指标
```
GET /api/woocommerce/customers/{id}/profile
```
**返回：** 客户基本信息 + 8个关键指标卡片数据
**整合：** 原来需要单独接口获取的关键指标，现在一次性返回

#### 3.4.2 客户图表数据
```
GET /api/woocommerce/customers/{id}/charts
```
**返回：** 商品购买统计柱状图 + 订单趋势折线图数据
**整合：** 将 `product-stats` 和 `order-trends` 合并为一个接口

#### 3.4.3 客户订单历史
```
GET /api/woocommerce/customers/{id}/orders
```
**返回：** 分页的订单列表数据

#### 3.4.4 客户心愿单
```
GET /api/woocommerce/customers/{id}/wishlist
```
**返回：** 心愿单商品列表

#### 3.4.5 客户行为分析和营销建议（可选）
```
GET /api/woocommerce/customers/{id}/insights
```
**返回：** 购买行为特征 + 个性化营销建议
**整合：** 将行为分析和营销建议合并为一个接口

**整合优势：**
- 减少HTTP请求次数，提升页面加载速度
- 相关数据一次性获取，减少前端状态管理复杂度
- 后端可以优化SQL查询，避免重复计算

**接口整合对比表：**

| 功能模块 | 整合前 | 整合后 | 说明 |
|---------|--------|--------|------|
| 图表数据 | 4个接口 | 2个接口 | RFM和Cohort图表数据整合到分析接口 |
| 客户详情 | 7个接口 | 5个接口 | 关键指标整合到profile，图表数据合并 |
| **总计** | **19个接口** | **15个接口** | **减少4个接口，优化21%** |

## 4. 图表展示设计

### 4.1 客户列表页面图表 (6个图表)

#### 4.1.1 统计卡片组 (5个卡片)
- 总客户数
- 本月新增客户
- 回头客数量
- 平均客户价值
- 总收入

#### 4.1.2 客户状态分布饼状图
- 付费客户 vs 未付费客户
- 支持点击筛选列表

#### 4.1.3 国家分布饼状图
- 各国客户数量分布
- 支持点击筛选列表

#### 4.1.4 客户价值分段饼状图
- 高价值/中价值/低价值客户分布
- 基于RFM模型分群

#### 4.1.5 客户趋势折线图
- 新增客户趋势线
- 回头客趋势线
- 收入趋势线
- 支持时间范围切换

#### 4.1.6 Cohort留存率热力图
- 按月份显示留存率
- 颜色深浅表示留存率高低

### 4.2 客户详情页面设计

#### 4.2.1 页面布局结构
```
┌─────────────────────────────────────────────────────────────┐
│ 客户基本信息 + 关键指标卡片组 (8个卡片，2行4列)               │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                    商品购买统计柱状图                        │
│ ████████████ Product A (5次)                               │
│ ████████ Product B (3次)                                   │
│ ██████ Product C (2次)                                     │
│ ██████ Product D (2次)                                     │
│ ████ Product E (1次)                                       │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                    订单趋势折线图                            │
│ 金额 │                                                     │
│ $100 │     ●                    ●                          │
│ $80  │        ●        ●                                   │
│ $60  │                    ●        ●                       │
│ $40  │                                ●                    │
│      └─────────────────────────────────────────────────────│
│       2月   3月   4月   5月   6月   7月   8月   9月   10月    │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                    订单历史列表                              │
│ 订单号     │ 日期       │ 状态   │ 金额    │ 商品数 │ 查看详情 │
│ #12345    │ 2025-10-14 │ 已完成 │ $73.98  │   2   │  查看   │
│ #12344    │ 2025-10-12 │ 已完成 │ $69.99  │   1   │  查看   │
└─────────────────────────────────────────────────────────────┘
```

#### 4.2.2 关键指标卡片组 (8个卡片)
```
┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│ 总订单数     │ │ 总消费金额   │ │ 平均订单价值 │ │ 客户生命周期 │
│    12       │ │  $1,247.89  │ │   $103.99   │ │   8个月     │
└─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘

┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐
│ 首次购买     │ │ 最后购买     │ │ 购买频率     │ │ 流失风险     │
│ 2025-02-14  │ │  15天前     │ │ 1.5次/月    │ │    低       │
└─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘
```

**指标说明：**
- **总订单数** - 客户忠诚度指标
- **总消费金额** - 客户价值指标  
- **平均订单价值** - 单次购买力
- **客户生命周期** - 从首购到现在的时间
- **首次购买** - 客户注册转化情况
- **最后购买** - 客户活跃度
- **购买频率** - 复购习惯
- **流失风险** - 基于购买间隔预测

#### 4.2.3 商品购买统计柱状图（独占一行）
- 显示该客户购买最多的商品TOP10
- 横轴：商品名称，纵轴：购买次数
- 支持点击查看商品详情
- 图表高度：400px

#### 4.2.4 订单趋势折线图（独占一行）
- 显示客户的订单时间分布和购买频率
- 双Y轴：左侧订单金额，右侧订单数量
- 横轴：时间（按月显示）
- 图表高度：350px

#### 4.2.5 订单历史列表（独占一行）
- 显示最近10单订单记录
- 支持分页查看全部订单
- 支持点击查看订单详情
- 表格字段：订单号、日期、状态、金额、商品数、操作

## 5. 数据库查询核心逻辑

### 站点筛选说明
所有分析查询都支持两种模式：
- **全部站点模式：** 传入 `site_id = NULL`，统计所有站点的数据
- **指定站点模式：** 传入具体的 `site_id` 值，只统计该站点的数据

**PHP调用示例：**
```php
// 全部站点统计
$result = $service->getNewCustomerStats([
    'site_id' => null,  // NULL = 全部站点
    'start_date' => '2024-07-01',
    'end_date' => '2024-07-31'
]);

// 指定站点统计  
$result = $service->getNewCustomerStats([
    'site_id' => 1,     // 指定站点ID
    'start_date' => '2024-07-01', 
    'end_date' => '2024-07-31'
]);
```

### 5.1 新增用户统计（支持站点筛选）
```sql
-- 新增用户：首次下单在指定时间段内的客户（支持全部/指定站点）
WITH new_customers AS (
    SELECT 
        c.id as customer_id,
        MIN(o.date_created) as first_order_date
    FROM wc_customers c
    JOIN wc_orders o ON c.id = o.customer_id
    WHERE (? IS NULL OR c.site_id = ?)  -- 站点筛选：NULL=全部站点，有值=指定站点
      AND (? IS NULL OR o.site_id = ?)  -- 订单站点筛选
      AND o.status IN ('completed', 'processing', 'on-hold')  -- 只统计有效订单
      AND CAST(o.total AS DECIMAL(10,2)) >= 1.00              -- 排除测试订单
      AND o.date_created BETWEEN ? AND ?
    GROUP BY c.id
    HAVING MIN(o.date_created) BETWEEN ? AND ?
)
SELECT 
    COUNT(DISTINCT nc.customer_id) as new_customer_count,
    COUNT(o.id) as order_count,
    SUM(CAST(o.total AS DECIMAL(10,2))) as total_sales
FROM new_customers nc
JOIN wc_orders o ON nc.customer_id = o.customer_id
WHERE (? IS NULL OR o.site_id = ?)  -- 站点筛选
  AND o.date_created BETWEEN ? AND ?
  AND o.status IN ('completed', 'processing', 'on-hold')
  AND CAST(o.total AS DECIMAL(10,2)) >= 1.00
```

### 5.2 回头客统计（支持站点筛选）
```sql
-- 回头客：首次下单在指定时间段之前，但在时间段内有订单的客户（支持全部/指定站点）
WITH returning_customers AS (
    SELECT 
        c.id as customer_id,
        MIN(o.date_created) as first_order_date
    FROM wc_customers c
    JOIN wc_orders o ON c.id = o.customer_id
    WHERE (? IS NULL OR c.site_id = ?)  -- 站点筛选：NULL=全部站点，有值=指定站点
      AND (? IS NULL OR o.site_id = ?)  -- 订单站点筛选
      AND o.status IN ('completed', 'processing', 'on-hold')  -- 只统计有效订单
      AND CAST(o.total AS DECIMAL(10,2)) >= 1.00              -- 排除测试订单
    GROUP BY c.id
    HAVING MIN(o.date_created) < ?
)
SELECT 
    COUNT(DISTINCT rc.customer_id) as returning_customer_count,
    COUNT(o.id) as order_count,
    SUM(CAST(o.total AS DECIMAL(10,2))) as total_sales
FROM returning_customers rc
JOIN wc_orders o ON rc.customer_id = o.customer_id
WHERE (? IS NULL OR o.site_id = ?)  -- 站点筛选
  AND o.date_created BETWEEN ? AND ?
  AND o.status IN ('completed', 'processing', 'on-hold')
  AND CAST(o.total AS DECIMAL(10,2)) >= 1.00
```

### 5.3 RFM模型分析（支持站点筛选）
```sql
-- Recency(最近购买), Frequency(购买频率), Monetary(消费金额) - 支持全部/指定站点
WITH rfm_data AS (
    SELECT 
        c.id,
        DATEDIFF(CURDATE(), MAX(o.date_created)) as recency_days,
        COUNT(o.id) as frequency,
        SUM(CAST(o.total AS DECIMAL(10,2))) as monetary
    FROM wc_customers c
    JOIN wc_orders o ON c.id = o.customer_id
    WHERE (? IS NULL OR c.site_id = ?)  -- 站点筛选：NULL=全部站点，有值=指定站点
      AND (? IS NULL OR o.site_id = ?)  -- 订单站点筛选
      AND o.status IN ('completed', 'processing', 'on-hold')  -- 只统计有效订单
      AND CAST(o.total AS DECIMAL(10,2)) >= 1.00              -- 排除测试订单
      AND o.date_created >= '2020-01-01'                      -- 排除异常历史数据
    GROUP BY c.id
    HAVING frequency >= 1 AND monetary >= 1.00                -- 确保有效客户
),
rfm_scores AS (
    SELECT *,
        NTILE(5) OVER (ORDER BY recency_days DESC) as R_score,
        NTILE(5) OVER (ORDER BY frequency ASC) as F_score,
        NTILE(5) OVER (ORDER BY monetary ASC) as M_score
    FROM rfm_data
)
SELECT 
    CONCAT(R_score, F_score, M_score) as RFM_segment,
    COUNT(*) as customer_count,
    AVG(monetary) as avg_monetary_value,
    AVG(frequency) as avg_frequency,
    AVG(recency_days) as avg_recency_days
FROM rfm_scores
GROUP BY R_score, F_score, M_score
ORDER BY R_score DESC, F_score DESC, M_score DESC
```

### 5.4 Cohort留存率分析
```sql
-- 按首购月份分组，追踪后续月份的复购情况
WITH first_purchase AS (
    SELECT 
        c.id,
        c.email,
        DATE_FORMAT(MIN(o.date_created), '%Y-%m') as cohort_month
    FROM wc_customers c
    JOIN wc_orders o ON c.id = o.customer_id
    WHERE o.site_id = ?
    GROUP BY c.id, c.email
),
purchase_activity AS (
    SELECT 
        fp.cohort_month,
        fp.id as customer_id,
        DATE_FORMAT(o.date_created, '%Y-%m') as purchase_month,
        PERIOD_DIFF(
            DATE_FORMAT(o.date_created, '%Y%m'),
            DATE_FORMAT(STR_TO_DATE(fp.cohort_month, '%Y-%m'), '%Y%m')
        ) as period_number
    FROM first_purchase fp
    JOIN wc_orders o ON fp.id = o.customer_id
    WHERE o.site_id = ?
)
SELECT 
    cohort_month,
    period_number,
    COUNT(DISTINCT customer_id) as customers
FROM purchase_activity
GROUP BY cohort_month, period_number
ORDER BY cohort_month, period_number
```

### 5.5 客户详情页面查询逻辑

#### 5.5.1 客户基础信息和关键指标
```sql
-- 获取客户基础信息和统计指标
SELECT 
    c.*,
    COUNT(o.id) as total_orders,
    COALESCE(SUM(CAST(o.total AS DECIMAL(10,2))), 0) as total_spent,
    COALESCE(AVG(CAST(o.total AS DECIMAL(10,2))), 0) as avg_order_value,
    MIN(o.date_created) as first_order_date,
    MAX(o.date_created) as last_order_date,
    DATEDIFF(CURDATE(), MIN(o.date_created)) as customer_lifespan_days,
    DATEDIFF(CURDATE(), MAX(o.date_created)) as days_since_last_order
FROM wc_customers c
LEFT JOIN wc_orders o ON c.id = o.customer_id AND o.site_id = ?
WHERE c.id = ?
GROUP BY c.id
```

#### 5.5.2 商品购买统计
```sql
-- 获取客户最常购买的商品TOP10
SELECT 
    p.name as product_name,
    p.id as product_id,
    COUNT(op.id) as purchase_count,
    SUM(CAST(op.total AS DECIMAL(10,2))) as total_amount,
    MAX(o.date_created) as last_purchase_date
FROM wc_order_products op
JOIN wc_orders o ON op.order_id = o.id  
JOIN wc_products p ON op.product_id = p.id
WHERE o.customer_id = ? AND o.site_id = ?
GROUP BY p.id, p.name
ORDER BY purchase_count DESC, total_amount DESC
LIMIT 10
```

#### 5.5.3 订单趋势数据
```sql
-- 获取客户订单趋势（按月统计）
SELECT 
    DATE_FORMAT(date_created, '%Y-%m') as month,
    COUNT(*) as order_count,
    SUM(CAST(total AS DECIMAL(10,2))) as total_amount,
    AVG(CAST(total AS DECIMAL(10,2))) as avg_amount
FROM wc_orders 
WHERE customer_id = ? AND site_id = ?
GROUP BY DATE_FORMAT(date_created, '%Y-%m')
ORDER BY month ASC
```

#### 5.5.4 订单历史列表
```sql
-- 获取客户订单历史（分页）
SELECT 
    o.id,
    o.number as order_number,
    o.date_created,
    o.status,
    o.total,
    COUNT(op.id) as product_count
FROM wc_orders o
LEFT JOIN wc_order_products op ON o.id = op.order_id
WHERE o.customer_id = ? AND o.site_id = ?
GROUP BY o.id
ORDER BY o.date_created DESC
LIMIT ? OFFSET ?
```

## 6. 技术实现要点

### 6.1 数据准确性分析（重要）

#### 6.1.1 各分析模块的潜在偏差和优化方案

| 分析模块 | 可行性 | 潜在误差点 | 优化建议 |
|---------|--------|-----------|---------|
| **新增客户分析** | ✅ | 同一邮箱跨站点注册多次，会被重复统计 | 提供全部站点和指定站点两种筛选模式 |
| **回头客分析** | ✅ | 若客户有退单或取消订单仍计入复购 | status IN ('completed', 'processing') 限定有效订单 |
| **RFM模型** | ✅ | 金额/频率取全部历史订单，若测试单未排除会偏高 | 在分析前过滤金额过小订单（如 total < 1） |
| **CLV分析** | ⚠️ | 预测模型若为静态平均法，误差会大 | 引入时间序列回归或分群预测模型 |
| **Cohort分析** | ✅ | 若客户首单日期异常（导入数据），会影响留存曲线 | 预处理阶段校准首购日期并剔除异常用户 |
| **复购行为分析** | ✅ | 多站点分布导致周期不一致 | 可在分析层面增加 site_id 维度聚合 |

#### 6.1.2 数据质量保障措施

**订单状态过滤：**
```sql
-- 只统计有效订单，排除测试单和异常订单
WHERE o.status IN ('completed', 'processing', 'on-hold')
  AND CAST(o.total AS DECIMAL(10,2)) >= 1.00  -- 排除金额过小的测试订单
  AND o.date_created >= '2020-01-01'          -- 排除异常历史数据
```

**站点筛选逻辑：**
```sql
-- 方案一：全部站点统计
SELECT 
    COUNT(DISTINCT id) as total_customers,
    COUNT(DISTINCT LOWER(TRIM(email))) as unique_emails
FROM wc_customers 
-- 不添加 WHERE site_id 条件

-- 方案二：指定站点统计  
SELECT 
    COUNT(DISTINCT id) as site_customers,
    COUNT(DISTINCT LOWER(TRIM(email))) as unique_emails
FROM wc_customers 
WHERE site_id = ?  -- 添加站点筛选参数
```

**异常数据检测：**
```sql
-- 检测异常订单数据
SELECT 
    customer_id,
    COUNT(*) as order_count,
    AVG(CAST(total AS DECIMAL(10,2))) as avg_amount
FROM wc_orders 
WHERE date_created >= CURDATE() - INTERVAL 1 DAY
GROUP BY customer_id
HAVING order_count > 50 OR avg_amount > 10000  -- 异常阈值
```

### 6.2 数据库查询优化
- 建立必要的索引（customer_id, site_id, date_created等）
- 使用分页查询避免大数据量问题
- 合理使用缓存减少重复计算

### 6.3 前端交互设计
- 图表联动筛选
- 实时数据更新
- 响应式设计适配不同屏幕

### 6.4 性能优化
- 异步加载图表数据
- 数据缓存策略
- 分页和虚拟滚动

## 7. 开发优先级

### Phase 1 (核心功能) - 优先开发
1. ✅ 客户列表查询和筛选 (已完成)
2. 🔄 基础统计分析接口 (3.2.1 - 3.2.4)
3. 🔄 主要图表展示 (4.1.1 - 4.1.5)

### Phase 2 (高级分析) - 第二阶段
1. 🔄 RFM模型分析 (3.2.5)
2. 🔄 Cohort留存分析 (3.2.7)
3. 🔄 客户详情画像 (3.4.1 - 3.4.3)

### Phase 3 (智能功能) - 第三阶段
1. 🔄 CLV预测 (3.2.6)
2. 🔄 营销建议 (3.4.7)
3. 🔄 流失预警 (3.4.6)

## 8. 总结

**基于已有客户列表和筛选功能，整合后需要开发：**
- **15个API接口** (数据分析8个 + 图表数据2个 + 客户详情5个)
- **8个图表组件** (列表页6个 + 详情页2个)
- **1个主要页面**（客户详情页，列表页已有）

**接口整合优化：**
- 原计划19个接口 → 整合后15个接口
- 减少4个接口，提升开发效率和系统性能
- 相关数据合并返回，减少前端请求次数

**客户详情页面包含：**
- **8个关键指标卡片** - 展示客户核心数据
- **1个商品购买统计柱状图** - 独占一行，显示TOP10商品
- **1个订单趋势折线图** - 独占一行，显示时间趋势
- **1个订单历史表格** - 独占一行，支持分页

**关键数据表关系：**
- `wc_customers` ↔ `wc_orders` (通过customer_id)
- `wc_orders` ↔ `woocommerce_site` (通过site_id)
- `wc_order_billing` (地址信息，国家筛选)

**核心分析维度：**
- 以邮箱为客户唯一标识
- 时间区间逻辑（区间内 vs 区间前）
- 多站点支持
- 国家地区筛选

这个系统将为运营团队提供全面的客户数据洞察，支持数据驱动的营销决策和客户关系管理。
