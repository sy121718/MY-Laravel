# 销售和流量分析 API 文档

## 接口概述

销售和流量分析接口提供 Amazon 风格的销售报表数据，支持按日/周/月维度统计订单销售额、商品浏览量、转化率等核心指标。

**接口地址：** `http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic`

**请求方式：** `GET`

**认证方式：** Bearer Token (JWT)

---

## 请求参数

### 必填参数

无

### 可选参数

| 参数名 | 类型 | 说明 | 示例 | 默认值 |
|--------|------|------|------|--------|
| `site_id` | integer | 站点 ID，筛选指定站点的数据 | `1` | - |
| `start_date` | string | 开始日期，格式 `YYYY-MM-DD` | `2025-10-01` | 订单数据最早日期 |
| `end_date` | string | 结束日期，格式 `YYYY-MM-DD` | `2025-10-31` | 订单数据最晚日期 |
| `group_by` | string | 分组方式：`day`（按天）、`week`（按周）、`month`（按月） | `day` | `day` |
| `zoom` | string | 快捷时间范围：`7D`、`1M`、`3M`、`6M`、`1Y`、`2Y` | `1M` | - |
| `page` | integer | 页码，从 1 开始 | `1` | `1` |
| `limit` | integer | 每页条数，最大 200 | `50` | `10` |

### 参数说明

#### 1. 时间范围参数优先级

```
zoom > (start_date + end_date) > 订单数据时间范围
```

- 如果提供 `zoom`，则忽略 `start_date` 和 `end_date`
- 如果提供 `start_date` 和 `end_date`，使用指定范围
- 如果都不提供，使用订单数据的完整时间范围

#### 2. zoom 快捷时间范围

| 值 | 说明 | 计算方式 |
|----|------|---------|
| `7D` | 最近 7 天 | 今天往前推 7 天 |
| `1M` | 最近 1 个月 | 今天往前推 1 个月 |
| `3M` | 最近 3 个月 | 今天往前推 3 个月 |
| `6M` | 最近 6 个月 | 今天往前推 6 个月 |
| `1Y` | 最近 1 年 | 今天往前推 1 年 |
| `2Y` | 最近 2 年 | 今天往前推 2 年 |

#### 3. group_by 分组方式

| 值 | 说明 | 日期标签格式 | 示例 |
|----|------|-------------|------|
| `day` | 按天分组 | `YYYY-MM-DD` | `2025-10-15` |
| `week` | 按周分组 | `YYYY-WWW` | `2025-W42` |
| `month` | 按月分组 | `YYYY-MM` | `2025-10` |

---

## 请求示例

### 示例 1：查询最近 1 个月的日销售数据

```javascript
// GET 请求
fetch('http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic?zoom=1M&group_by=day', {
  method: 'GET',
  headers: {
    'Authorization': 'Bearer YOUR_JWT_TOKEN',
    'Content-Type': 'application/json'
  }
})
.then(response => response.json())
.then(data => console.log(data));
```

### 示例 2：查询指定日期范围的周销售数据

```javascript
// GET 请求
const params = new URLSearchParams({
  start_date: '2025-10-01',
  end_date: '2025-10-31',
  group_by: 'week',
  page: 1,
  limit: 10
});

fetch(`http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic?${params}`, {
  method: 'GET',
  headers: {
    'Authorization': 'Bearer YOUR_JWT_TOKEN'
  }
})
.then(response => response.json())
.then(data => console.log(data));
```

### 示例 3：查询指定站点的月销售数据

```bash
# cURL 请求
curl -X GET "http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic?site_id=1&group_by=month&limit=50" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json"
```

---

## 响应数据

### 成功响应

**HTTP 状态码：** `200 OK`

**响应格式：**

```json
{
  "success": true,
  "code": 200,
  "message": "操作成功",
  "data": {
    "data": [
      {
        "date": "2025-10-15",
        "ordered_product_sales": 1234.56,
        "units_ordered": 45,
        "total_order_items": 38,
        "average_sales_per_order_item": 32.49,
        "average_units_per_order_item": 1.18,
        "average_selling_price": 27.43,
        "sessions_total": 150,
        "order_item_session_percentage": 25.33
      }
    ],
    "pagination": {
      "total": 90,
      "per_page": 20,
      "current_page": 1,
      "last_page": 5,
      "from": 1,
      "to": 20
    }
  },
  "timestamp": 1761549798
}
```

### 响应字段说明

#### 数据字段 (data.data[])

| 字段名 | 类型 | 说明 | 单位 |
|--------|------|------|------|
| `date` | string | 日期标签，格式根据 `group_by` 变化 | - |
| `ordered_product_sales` | float | 订单商品销售额（该时间段所有已完成订单的总金额） | 货币 |
| `units_ordered` | integer | 订购数量（所有订单商品的数量总和） | 件 |
| `total_order_items` | integer | 订单商品项总数（订单商品记录数） | 项 |
| `average_sales_per_order_item` | float | 每个订单商品项的平均销售额 | 货币 |
| `average_units_per_order_item` | float | 每个订单商品项的平均数量 | 件 |
| `average_selling_price` | float | 平均售价（销售额 / 数量） | 货币 |
| `sessions_total` | integer | 总浏览量（该时间段有订单的商品的浏览次数） | 次 |
| `order_item_session_percentage` | float \| null | 订单项会话转化率（订单商品数 / 浏览量 × 100%） | % |

#### 分页字段 (data.pagination)

| 字段名 | 类型 | 说明 |
|--------|------|------|
| `total` | integer | 总记录数 |
| `per_page` | integer | 每页显示条数 |
| `current_page` | integer | 当前页码 |
| `last_page` | integer | 最后一页页码 |
| `from` | integer \| null | 当前页起始记录位置 |
| `to` | integer \| null | 当前页结束记录位置 |

### 字段计算公式

```javascript
// 平均销售额
average_sales_per_order_item = ordered_product_sales / total_order_items

// 平均数量
average_units_per_order_item = units_ordered / total_order_items

// 平均售价
average_selling_price = ordered_product_sales / units_ordered

// 转化率
order_item_session_percentage = (total_order_items / sessions_total) × 100
```

### 特殊说明

#### 1. 转化率可能超过 100%

这是正常现象，说明：
- 同一商品被多次购买
- 用户浏览 1 次后分多次下单
- 有回头客重复购买

**示例：**
```json
{
  "sessions_total": 1,
  "total_order_items": 3,
  "order_item_session_percentage": 300
}
```
含义：1 次浏览产生了 3 个订单商品项

#### 2. 转化率为 null 的情况

当 `sessions_total = 0` 时，`order_item_session_percentage` 返回 `null`，表示：
- 该时间段的订单商品没有浏览数据
- 无法计算转化率

#### 3. 浏览量统计逻辑

- ✅ 只统计**有订单的商品**的浏览量
- ✅ 同一商品的浏览量**只计算一次**（商品维度去重）
- ✅ 只统计**时间区间内**的浏览数据

---

## 错误响应

### 400 Bad Request - 参数错误

```json
{
  "success": false,
  "code": 400,
  "message": "参数验证失败",
  "data": {
    "errors": {
      "group_by": ["group_by 必须是 day、week 或 month 之一"]
    }
  },
  "timestamp": 1761549798
}
```

### 401 Unauthorized - 未授权

```json
{
  "success": false,
  "code": 401,
  "message": "Unauthenticated.",
  "data": null,
  "timestamp": 1761549798
}
```

### 500 Internal Server Error - 服务器错误

```json
{
  "success": false,
  "code": 500,
  "message": "服务器内部错误",
  "data": null,
  "timestamp": 1761549798,
  "debug": {
    "exception": "Exception",
    "message": "错误详情"
  }
}
```

---

## 完整示例

### Vue 3 + Axios

```vue
<template>
  <div class="sales-traffic">
    <h2>销售和流量分析</h2>
    
    <!-- 筛选条件 -->
    <div class="filters">
      <select v-model="groupBy">
        <option value="day">按天</option>
        <option value="week">按周</option>
        <option value="month">按月</option>
      </select>
      
      <select v-model="zoom">
        <option value="">自定义</option>
        <option value="7D">最近7天</option>
        <option value="1M">最近1个月</option>
        <option value="3M">最近3个月</option>
      </select>
      
      <button @click="fetchData">查询</button>
    </div>
    
    <!-- 数据表格 -->
    <table v-if="salesData.length">
      <thead>
        <tr>
          <th>日期</th>
          <th>销售额</th>
          <th>订单数</th>
          <th>浏览量</th>
          <th>转化率</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in salesData" :key="item.date">
          <td>{{ item.date }}</td>
          <td>${{ item.ordered_product_sales.toFixed(2) }}</td>
          <td>{{ item.total_order_items }}</td>
          <td>{{ item.sessions_total }}</td>
          <td>
            <span v-if="item.order_item_session_percentage !== null">
              {{ item.order_item_session_percentage }}%
            </span>
            <span v-else>-</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import axios from 'axios';

const groupBy = ref('day');
const zoom = ref('1M');
const salesData = ref([]);

const fetchData = async () => {
  try {
    const params = {
      group_by: groupBy.value,
      limit: 50
    };
    
    if (zoom.value) {
      params.zoom = zoom.value;
    }
    
    const response = await axios.get(
      'http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic',
      {
        params,
        headers: {
          'Authorization': `Bearer ${localStorage.getItem('token')}`
        }
      }
    );
    
    if (response.data.success) {
      salesData.value = response.data.data.data;
    }
  } catch (error) {
    console.error('获取数据失败:', error);
  }
};

// 组件加载时获取数据
fetchData();
</script>
```

### React + Fetch

```jsx
import React, { useState, useEffect } from 'react';

function SalesTrafficReport() {
  const [groupBy, setGroupBy] = useState('day');
  const [zoom, setZoom] = useState('1M');
  const [salesData, setSalesData] = useState([]);
  const [loading, setLoading] = useState(false);

  const fetchData = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({
        group_by: groupBy,
        limit: 50,
        ...(zoom && { zoom })
      });

      const response = await fetch(
        `http://127.0.0.1:8080/api/woocommerce/reports/salesTraffic?${params}`,
        {
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
            'Content-Type': 'application/json'
          }
        }
      );

      const result = await response.json();
      
      if (result.success) {
        setSalesData(result.data.data);
      }
    } catch (error) {
      console.error('获取数据失败:', error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  return (
    <div className="sales-traffic">
      <h2>销售和流量分析</h2>
      
      <div className="filters">
        <select value={groupBy} onChange={(e) => setGroupBy(e.target.value)}>
          <option value="day">按天</option>
          <option value="week">按周</option>
          <option value="month">按月</option>
        </select>
        
        <select value={zoom} onChange={(e) => setZoom(e.target.value)}>
          <option value="">自定义</option>
          <option value="7D">最近7天</option>
          <option value="1M">最近1个月</option>
          <option value="3M">最近3个月</option>
        </select>
        
        <button onClick={fetchData} disabled={loading}>
          {loading ? '加载中...' : '查询'}
        </button>
      </div>
      
      {salesData.length > 0 && (
        <table>
          <thead>
            <tr>
              <th>日期</th>
              <th>销售额</th>
              <th>订单数</th>
              <th>浏览量</th>
              <th>转化率</th>
            </tr>
          </thead>
          <tbody>
            {salesData.map(item => (
              <tr key={item.date}>
                <td>{item.date}</td>
                <td>${item.ordered_product_sales.toFixed(2)}</td>
                <td>{item.total_order_items}</td>
                <td>{item.sessions_total}</td>
                <td>
                  {item.order_item_session_percentage !== null 
                    ? `${item.order_item_session_percentage}%` 
                    : '-'}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
}

export default SalesTrafficReport;
```

---

## 数据更新说明

### 浏览量数据来源

浏览量数据存储在商品表的 `daily_views` 字段（JSON 格式）：

```json
{
  "2025-10-24": 9,
  "2025-10-27": 2
}
```

**更新方式：**
1. 通过第三方分析插件（如 Google Analytics）收集
2. 通过商品详情页埋点统计
3. 手动导入浏览数据

**注意事项：**
- 浏览量需要与订单日期匹配才能计算转化率
- 建议每日定时更新浏览量数据

---

## 常见问题 (FAQ)

### Q1: 为什么转化率会超过 100%？

**A:** 这是正常的业务逻辑。在订单维度统计下，如果同一商品被多次购买，或者用户浏览 1 次后分多次下单，转化率就会超过 100%。这说明该商品很受欢迎或有较高的复购率。

### Q2: 为什么有些日期的浏览量是 0？

**A:** 可能原因：
1. 该日期的订单商品没有浏览量数据
2. 商品的 `daily_views` 字段为空
3. 浏览量的日期与订单日期不匹配

### Q3: total_order_items 和 units_ordered 的区别？

**A:**
- `total_order_items`: 订单商品**项**数（订单明细行数）
- `units_ordered`: 商品**数量**总和

**示例：**
- 订单 A：商品 1 × 2 件，商品 2 × 1 件
- `total_order_items = 2`（2 个商品项）
- `units_ordered = 3`（总共 3 件商品）

### Q4: 如何理解 sessions_total 的统计逻辑？

**A:** `sessions_total` 只统计**有订单的商品**的浏览量：
1. 先获取该时间段的所有订单
2. 提取订单中的商品（去重）
3. 累加这些商品在该时间段的浏览量
4. 如果某商品有浏览量但没订单，**不计入统计**

---

## 技术支持

如有问题，请联系开发团队或提交 Issue。

**文档版本：** v1.0  
**最后更新：** 2025-10-27
