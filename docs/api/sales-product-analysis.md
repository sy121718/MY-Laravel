# WooCommerce 商品销售分析接口文档

## 📋 目录
- [基本信息](#基本信息)
- [接口描述](#接口描述)
- [请求参数](#请求参数)
- [响应数据](#响应数据)
- [商品类型说明](#商品类型说明)
- [数据聚合逻辑](#数据聚合逻辑)
- [错误码说明](#错误码说明)
- [使用示例](#使用示例)

---

## 基本信息

| 项目 | 内容 |
|------|------|
| **接口名称** | 商品销售分析 |
| **接口地址** | `http://127.0.0.1:8080/api/woocommerce/reports/salesProduct` |
| **请求方式** | `GET` 
| **服务类** | `App\Services\Woocommerce\Reports\SalesProductService` |
| **认证方式** | Bearer Token (可选) |

---

## 接口描述

该接口用于分析 WooCommerce 商品销售数据，提供全面的销售统计和分析功能。

### ✨ 核心功能

- ✅ **区分销售类型**: 自动识别直接销售和捆绑包销售
- ✅ **捆绑包解析**: 智能解析捆绑包配置，映射子商品
- ✅ **变体聚合**: 自动聚合变体商品销售数据到主体商品
- ✅ **时间筛选**: 支持按时间范围筛选订单
- ✅ **站点筛选**: 支持多站点独立统计
- ✅ **灵活分页**: 支持自定义分页大小和页码
- ✅ **精确计算**: 所有金额保留2位小数，使用四舍五入

### 🎯 适用场景

- 商品销售报表生成
- 捆绑包效果分析
- 库存补货决策
- 销售趋势分析
- 商品热度排名

---

## 请求参数

### Query Parameters

| 参数名 | 类型 | 必填 | 默认值 | 取值范围 | 说明 |
|--------|------|------|--------|----------|------|
| `start_date` | string | 否 | - | `YYYY-MM-DD` | 开始日期，例: `2025-09-01` |
| `end_date` | string | 否 | - | `YYYY-MM-DD` | 结束日期，例: `2025-09-30` |
| `site_id` | integer | 否 | - | 1, 2 | 站点ID (1=kiksmoke.com, 2=kikvapz.com) |
| `page` | integer | 否 | 1 | >= 1 | 页码，最小值为1 |
| `limit` | integer | 否 | 20 | 1-200 | 每页数量，最小1，最大200 |

### 参数说明

#### start_date & end_date
- 两个参数需同时使用
- 用于筛选订单创建时间范围
- 不传则查询所有时间的数据
- 日期格式必须为 `YYYY-MM-DD`

#### site_id
- 用于筛选特定站点的数据
- 站点信息:
  - `1`: kiksmoke.com (测试站)
  - `2`: kikvapz.com (主站)

#### page & limit
- 用于数据分页
- 页码超出范围时自动重置为最后一页
- `limit` 限制在 1-200 之间，防止一次性加载过多数据

---

## 响应数据

### 响应结构

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": {
      "summary": {
        "total_products": 49,
        "total_orders": 218,
        "total_products_sold": 225,
        "total_revenue": 12298.03
      },
      "products": [
        // 商品数组
      ]
    },
    "pagination": {
      "total": 49,
      "per_page": 20,
      "current_page": 1,
      "last_page": 3,
      "from": 1,
      "to": 20
    }
  },
  "timestamp": 1761728591
}
```

**响应字段说明**:

| 字段 | 类型 | 说明 |
|------|------|------|
| `success` | boolean | 请求是否成功 |
| `code` | integer | 状态码 (200=成功) |
| `message` | string | 响应消息 |
| `data` | object | 实际数据 (包含 data 和 pagination) |
| `timestamp` | integer | 响应时间戳 (Unix时间戳) |

---

### Summary 汇总数据

```json
{
  "summary": {
    "total_products": 49,
    "total_orders": 218,
    "total_products_sold": 225,
    "total_revenue": 12298.03
  }
}
```

| 字段 | 类型 | 说明 | 示例 |
|------|------|------|------|
| `total_products` | integer | 商品总数 (parent_id=0的商品) | 49 |
| `total_orders` | integer | 有效订单总数 | 218 |
| `total_products_sold` | integer | 售出商品总数量 | 225 |
| `total_revenue` | float | 总收入 (保留2位小数) | 12298.03 |

---

### Products 商品数据

#### 商品类型1: 捆绑包商品 (Bundle Product)

```json
{
  "product_id": 345230,
  "product_name": "[local] Complete Switch Bundle",
  "sku": "US_packs-Free-Shipping_Bundle1_1",
  "total_views": 7,
  "total_quantity": 118,
  "total_revenue": 8258.82,
  "total_order_count": 118,
  "direct_sales": {
    "variants": [
      {
        "product_id": 351911,
        "product_name": "Blue",
        "sku": "TEO-BLUE_6974203040757_1",
        "quantity": 72,
        "revenue": 0.00
      },
      {
        "product_id": 351924,
        "product_name": "Original",
        "sku": "NEAFS-Original-1.5_6974203040023_10",
        "quantity": 147,
        "revenue": 0.00
      }
    ]
  },
  "bundle_sales": null
}
```

**字段说明**:

| 字段 | 类型 | 说明 |
|------|------|------|
| `product_id` | integer | 商品ID |
| `product_name` | string | 商品名称 |
| `sku` | string | 商品SKU编码 |
| `total_views` | integer | 总浏览量 (基于 daily_views 聚合) |
| `total_quantity` | integer | 总销售数量 |
| `total_revenue` | float | 总收入 (保留2位小数) |
| `total_order_count` | integer | 订单数量 |
| `direct_sales` | object | 捆绑包内的子商品列表 |
| `direct_sales.variants` | array | 子商品数组 |
| `bundle_sales` | null | 捆绑包商品此字段为 null |

**子商品字段**:

| 字段 | 类型 | 说明 |
|------|------|------|
| `product_id` | integer | 子商品ID |
| `product_name` | string | 子商品名称 |
| `sku` | string | 子商品SKU |
| `quantity` | integer | 在捆绑包中的销售数量 |
| `revenue` | float | 子商品收入 (捆绑包中为0) |

---

#### 商品类型2: 主体商品 (Main Product)

```json
{
  "product_id": 351176,
  "product_name": "[Local] NEAFS Zero Nicotine Heated Sticks",
  "sku": "",
  "total_views": 0,
  "total_quantity": 797,
  "total_revenue": 1189.70,
  "total_order_count": 29,
  "direct_sales": {
    "total_quantity": 30,
    "total_revenue": 1189.70,
    "order_count": 29,
    "variants": [
      {
        "product_id": 351176,
        "product_name": "[Local] NEAFS Zero Nicotine Heated Sticks",
        "sku": "NEAFS-ORIGINAL-0_6974203040580_10",
        "quantity": 30,
        "revenue": 1189.70
      }
    ]
  },
  "bundle_sales": {
    "total_quantity": 767,
    "total_revenue": 0.00,
    "order_count": 0,
    "variants": [
      {
        "product_id": 351923,
        "product_name": "Menthol",
        "sku": "NEAFS-MENTHOL-0_6974203040665_10",
        "quantity": 219,
        "revenue": 0.00,
        "from_bundles": [
          {
            "bundle_product_id": 345230,
            "quantity": 219
          }
        ]
      }
    ]
  }
}
```

**direct_sales (直接销售) 字段**:

| 字段 | 类型 | 说明 |
|------|------|------|
| `total_quantity` | integer | 直接销售总数量 |
| `total_revenue` | float | 直接销售总收入 |
| `order_count` | integer | 直接销售订单数 |
| `variants` | array | 直接销售的变体列表 |

**bundle_sales (捆绑销售) 字段**:

| 字段 | 类型 | 说明 |
|------|------|------|
| `total_quantity` | integer | 捆绑销售总数量 |
| `total_revenue` | float | 捆绑销售总收入 (通常为0) |
| `order_count` | integer | 捆绑销售订单数 |
| `variants` | array | 作为捆绑包子商品的销售列表 |
| `variants[].from_bundles` | array | 来源捆绑包列表 |

---

#### 商品类型3: 零销售商品 (Zero Sales Product)

```json
{
  "product_id": 351403,
  "product_name": "PillowTalk Ice Control 40000 Disposable",
  "sku": "",
  "total_views": 0,
  "total_quantity": 0,
  "total_revenue": 0.00,
  "total_order_count": 0,
  "direct_sales": {
    "total_quantity": 0,
    "total_revenue": 0.00,
    "order_count": 0,
    "variants": []
  },
  "bundle_sales": {
    "total_quantity": 0,
    "total_revenue": 0.00,
    "order_count": 0,
    "variants": []
  }
}
```

**说明**: 所有商品都会返回，即使没有销售数据，方便前端统一处理。

---

### Pagination 分页数据

```json
{
  "pagination": {
    "total": 49,
    "per_page": 20,
    "current_page": 1,
    "last_page": 3,
    "from": 1,
    "to": 20
  }
}
```

| 字段 | 类型 | 说明 | 示例 |
|------|------|------|------|
| `total` | integer | 总记录数 | 49 |
| `per_page` | integer | 每页数量 | 20 |
| `current_page` | integer | 当前页码 | 1 |
| `last_page` | integer | 最后一页页码 | 3 |
| `from` | integer | 当前页起始序号 | 1 |
| `to` | integer | 当前页结束序号 | 20 |

---

## 商品类型说明

### 1. 捆绑包商品 (Bundle Product)

**识别特征**:
- 订单的 `meta_data` 中包含 `_wpo_options` 字段
- 包含多个子商品配置选项
- 通过站点 SKU 配置映射子商品

**数据结构特点**:
- `direct_sales.variants`: 包含捆绑包内的所有子商品
- `bundle_sales`: 为 `null`

**示例商品**:
- `[local] Complete Switch Bundle` (ID: 345230)
- 包含: TEO设备(1个) + 口味包(3+3+4包)

---

### 2. 主体商品 (Main Product)

**识别特征**:
- `parent_id = 0` (主体商品)
- 可以有多个变体 (颜色/规格/口味)
- 既可以直接购买，也可能出现在捆绑包中

**数据结构特点**:
- `direct_sales`: 记录直接购买的数据
- `bundle_sales`: 记录作为捆绑包子商品的销售数据
- `bundle_sales.variants[].from_bundles`: 记录来自哪些捆绑包

**示例商品**:
- `[Local] NEAFS TEO Heating Device` (ID: 351146)
  - 变体: Blue, Green, Gold, Gray
- `[Local] NEAFS Zero Nicotine Heated Sticks` (ID: 351176)
  - 变体: Original, Menthol, Blueberry, Ice Orange

---

### 3. 变体商品 (Variation)

**识别特征**:
- `parent_id > 0` (属于某个主体商品)
- 有具体的 SKU 和价格
- 通常表示颜色、规格、口味等选项

**数据处理**:
- 变体的订单会自动聚合到主体商品中
- 在 `direct_sales.variants` 或 `bundle_sales.variants` 中显示

**示例变体**:
- Blue (ID: 351911, parent_id: 351146)
- Original (ID: 351918, parent_id: 351176)

---

## 数据聚合逻辑

### 订单筛选条件

只统计以下状态的订单:

```php
✅ 'completed'  - 已完成
✅ 'processing' - 处理中
✅ 'on-hold'    - 等待中

❌ 'cancelled'  - 已取消
❌ 'failed'     - 失败
❌ 'refunded'   - 已退款
❌ 'pending'    - 待处理
```

**其他条件**:
- `total >= 1.0` (订单金额 >= 1美元)
- 如果指定时间范围，则筛选 `date_created` 在范围内的订单

---

### 捆绑包解析流程

```
1. 检测订单类型
   ↓
   检查 meta_data 中是否有 _wpo_options
   ↓
2. 提取子商品信息
   ↓
   解析 _wpo_options → 获取商品名称和数量
   例: "Blau x 1", "NEAFS Menthol Nikotinfrei x 3"
   ↓
3. SKU 映射
   ↓
   通过站点 sku_config 将商品名称映射到 product_id
   支持: 精确匹配 → 忽略大小写 → 去后缀匹配
   ↓
4. 数据聚合
   ↓
   将子商品销量累加到对应主体商品的 bundle_sales 中
```

---

### 销量计算规则

#### 捆绑包商品

```
total_quantity = 捆绑包销售数量
total_revenue = 捆绑包销售金额

direct_sales.variants = [
  {
    子商品A: quantity = 捆绑包数量 × 配置数量
    子商品B: quantity = 捆绑包数量 × 配置数量
  }
]
```

**示例**:
```
销售1个 Complete Switch Bundle (包含: Blue x1, Original x3)
↓
捆绑包: total_quantity = 1, total_revenue = 69.99
子商品: Blue.quantity = 1, Original.quantity = 3
```

#### 主体商品

```
total_quantity = direct_sales.total_quantity + bundle_sales.total_quantity
total_revenue = direct_sales.total_revenue + bundle_sales.total_revenue

direct_sales.total_quantity = 直接购买的数量总和
bundle_sales.total_quantity = 在捆绑包中的销售数量总和
```

---

### 金额精度处理

所有金额字段使用以下规则:

```php
round($value, 2, PHP_ROUND_HALF_UP)
```

- **保留2位小数**
- **四舍五入** (0.125 → 0.13, 0.124 → 0.12)
- **适用字段**: 所有 `revenue`、`total_revenue` 字段

---

## 错误码说明

| HTTP状态码 | 错误码 | 说明 | 解决方案 |
|-----------|--------|------|----------|
| 200 | - | 请求成功 | - |
| 400 | INVALID_PARAMS | 参数错误 | 检查参数格式和取值范围 |
| 401 | UNAUTHORIZED | 未授权 | 提供有效的认证令牌 |
| 404 | NOT_FOUND | 接口不存在 | 检查请求URL |
| 500 | SERVER_ERROR | 服务器错误 | 联系技术支持 |

---

## 使用示例

### 示例1: 查询所有商品销售数据

**请求**:
```bash
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct
```

**响应**:
```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": {
      "summary": {
        "total_products": 49,
        "total_orders": 218,
        "total_products_sold": 225,
        "total_revenue": 12298.03
      },
      "products": [...]
    },
    "pagination": {
      "total": 49,
      "per_page": 20,
      "current_page": 1,
      "last_page": 3,
      "from": 1,
      "to": 20
    }
  },
  "timestamp": 1761728591
}
```

---

### 示例2: 查询9月份销售数据

**请求**:
```bash
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?start_date=2025-09-01&end_date=2025-09-30
```

**响应**:
```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": {
      "summary": {
        "total_products": 49,
        "total_orders": 51,
        "total_products_sold": 65,
        "total_revenue": 3757.17
      },
      "products": [...]
    },
    "pagination": {
      "total": 49,
      "per_page": 20,
      "current_page": 1,
      "last_page": 3,
      "from": 1,
      "to": 20
    }
  },
  "timestamp": 1761728591
}
```

---

### 示例3: 查询指定站点数据

**请求**:
```bash
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?site_id=2
```

**说明**: 只返回 kikvapz.com (站点2) 的销售数据

---

### 示例4: 分页查询

**请求**:
```bash
# 第1页，每页10条
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?page=1&limit=10

# 第2页，每页10条
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?page=2&limit=10
```

**响应**:
```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": {
      "summary": {...},
      "products": [...]
    },
    "pagination": {
      "total": 49,
      "per_page": 10,
      "current_page": 1,
      "last_page": 5,
      "from": 1,
      "to": 10
    }
  },
  "timestamp": 1761728591
}
```

---

### 示例5: 组合查询

**请求**:
```bash
GET http://127.0.0.1:8080/api/woocommerce/reports/salesProduct?site_id=2&start_date=2025-09-01&end_date=2025-09-30&page=1&limit=20
```

**说明**: 查询站点2在2025年9月的销售数据，第1页，每页20条

---

## 最佳实践

### 1. 性能优化建议

- ✅ 优先使用时间范围筛选，避免查询全部数据
- ✅ 合理设置 `limit`，建议20-50条/页
- ✅ 使用站点筛选减少数据量
- ❌ 避免 `limit=200` 的大分页查询

### 2. 数据缓存建议

对于不频繁变动的历史数据，建议:
- 按月缓存历史销售数据
- 缓存时间: 24小时
- 只实时查询当月数据

### 3. 前端展示建议

**商品列表**:
- 显示: product_name, total_quantity, total_revenue
- 排序: 按 total_revenue 降序

**捆绑包详情**:
- 展开显示 direct_sales.variants
- 显示每个子商品的销量占比

**主体商品详情**:
- 区分显示 direct_sales 和 bundle_sales
- 在 bundle_sales 中显示 from_bundles 来源

---

## 技术说明

### 数据库表关系

```
wc_products (商品表)
  ↓ (parent_id)
  ├─ wc_products (变体表, parent_id > 0)
  │
  ↓ (product_id)
wc_order_products (订单商品表)
  ↓ (order_id)
wc_orders (订单表)

woocommerce_site (站点表)
  └─ sku_config (JSON, 捆绑包SKU映射配置)
```

### SKU 配置格式

```json
{
  "US_packs-Free-Shipping_Bundle1_1": {
    "Blau": "6974203040757",
    "Grün": "6974203040696",
    "Gold": "6974203040771",
    "Grau": "6974203040771",
    "NEAFS Original 1.5%": "6974203040023",
    "NEAFS Menthol 1.5%": "6974203040535"
  }
}
```

### 日志记录

接口执行过程中会记录详细日志:

```
storage/logs/laravel.log
```

日志内容包括:
- 查询参数
- 商品分类统计
- SKU 映射结果
- 数据聚合过程
- 性能指标

---

## 更新日志

### v1.0.0 (2025-10-30)
- ✅ 实现商品销售分析基础功能
- ✅ 支持捆绑包解析和子商品映射
- ✅ 支持直接销售和捆绑销售区分
- ✅ 实现手动分页功能
- ✅ 所有金额保留2位小数

---

## 联系方式

如有问题或建议，请联系:

- **技术支持**: 3153756239@qq.com
- **文档维护**: 开发团队
- **最后更新**: 2025-10-30

---

**© 2025 WooCommerce 销售分析系统**

