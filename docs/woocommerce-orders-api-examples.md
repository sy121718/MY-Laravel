# WooCommerce Orders API 使用示例

基于 [WooCommerce REST API 文档](https://woocommerce.github.io/woocommerce-rest-api-docs/?shell#orders) 的完整参数使用指南。

## 🚀 基础用法

### 1. 获取最新订单
```typescript
// 获取最新100个订单
const params: WooCommerceOrdersApiRequest = {
  per_page: 100,
  page: 1,
  orderby: 'date',
  order: 'desc'
};

// API调用
GET /api/woocommerce/orders?per_page=100&page=1&orderby=date&order=desc
```

### 2. 搜索特定订单
```typescript
// 搜索包含关键词的订单
const params: WooCommerceOrdersApiRequest = {
  search: 'John Smith',  // 搜索客户姓名
  per_page: 50
};

// 获取特定订单ID
const params: WooCommerceOrdersApiRequest = {
  include: '123,456,789'  // 只获取这些订单
};
```

## ⏰ 时间范围查询

### 1. 获取今日订单
```typescript
const today = new Date().toISOString().split('T')[0];
const params: WooCommerceOrdersApiRequest = {
  after: `${today}T00:00:00`,
  before: `${today}T23:59:59`,
  status: 'processing'
};
```

### 2. 获取本月订单
```typescript
const now = new Date();
const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);

const params: WooCommerceOrdersApiRequest = {
  after: monthStart.toISOString(),
  before: monthEnd.toISOString(),
  orderby: 'date',
  order: 'desc'
};
```

### 3. 获取指定日期范围的订单
```typescript
const params: WooCommerceOrdersApiRequest = {
  after: '2024-01-01T00:00:00',      // 2024年1月1日之后
  before: '2024-01-31T23:59:59',     // 2024年1月31日之前
  status: 'completed'
};
```

## 📊 状态和客户筛选

### 1. 按状态筛选
```typescript
// 获取已完成的订单
const params: WooCommerceOrdersApiRequest = {
  status: 'completed',
  per_page: 100
};

// 获取需要处理的订单
const params: WooCommerceOrdersApiRequest = {
  status: 'processing',
  orderby: 'date',
  order: 'asc'  // 最早的先处理
};
```

### 2. 按客户筛选
```typescript
// 获取特定客户的所有订单
const params: WooCommerceOrdersApiRequest = {
  customer: 123,  // 客户ID
  orderby: 'date',
  order: 'desc'
};
```

### 3. 按产品筛选
```typescript
// 获取包含特定产品的订单
const params: WooCommerceOrdersApiRequest = {
  product: 456,  // 产品ID
  status: 'completed'
};
```

## 🔄 高级查询

### 1. 分页获取大量数据
```typescript
// 分批获取所有订单
async function getAllOrders() {
  let page = 1;
  let hasMore = true;
  const allOrders = [];
  
  while (hasMore) {
    const params: WooCommerceOrdersApiRequest = {
      per_page: 100,
      page: page,
      orderby: 'id',
      order: 'asc'
    };
    
    const response = await fetchOrders(params);
    allOrders.push(...response.data);
    
    hasMore = response.data.length === 100;
    page++;
  }
  
  return allOrders;
}
```

### 2. 排除特定订单
```typescript
// 获取订单但排除特定ID
const params: WooCommerceOrdersApiRequest = {
  exclude: '123,456',  // 排除这些订单ID
  status: 'processing',
  per_page: 50
};
```

### 3. 获取子订单
```typescript
// 获取特定父订单的所有子订单
const params: WooCommerceOrdersApiRequest = {
  parent: 789,  // 父订单ID
  orderby: 'date'
};
```

## 📋 实际业务场景

### 1. 后台管理：获取待处理订单
```typescript
const params: WooCommerceOrdersApiRequest = {
  status: 'processing',
  orderby: 'date',
  order: 'asc',  // 最早的订单优先处理
  per_page: 50
};
```

### 2. 数据分析：获取本周销售数据
```typescript
const weekAgo = new Date();
weekAgo.setDate(weekAgo.getDate() - 7);

const params: WooCommerceOrdersApiRequest = {
  after: weekAgo.toISOString(),
  status: 'completed',
  orderby: 'date',
  order: 'desc'
};
```

### 3. 客服查询：查找客户订单
```typescript
// 方式1：通过客户ID查找
const params1: WooCommerceOrdersApiRequest = {
  customer: 123,
  orderby: 'date',
  order: 'desc'
};

// 方式2：通过搜索查找
const params2: WooCommerceOrdersApiRequest = {
  search: 'john@example.com',  // 搜索邮箱
  per_page: 20
};
```

### 4. 库存管理：查找包含特定产品的订单
```typescript
const params: WooCommerceOrdersApiRequest = {
  product: 456,  // 产品ID
  status: 'processing',
  after: '2024-01-01T00:00:00'  // 今年的订单
};
```

## 🎯 性能优化建议

### 1. 合理设置分页
```typescript
// ✅ 推荐：适中的分页大小
const params: WooCommerceOrdersApiRequest = {
  per_page: 50,  // 不要设置过大
  page: 1
};

// ❌ 避免：过大的分页可能导致超时
const params: WooCommerceOrdersApiRequest = {
  per_page: 1000  // 可能导致API超时
};
```

### 2. 使用精确的时间范围
```typescript
// ✅ 推荐：精确的时间范围
const params: WooCommerceOrdersApiRequest = {
  after: '2024-01-01T00:00:00',
  before: '2024-01-31T23:59:59'
};

// ❌ 避免：过大的时间范围
const params: WooCommerceOrdersApiRequest = {
  after: '2020-01-01T00:00:00'  // 时间跨度太大
};
```

### 3. 结合状态和时间筛选
```typescript
// ✅ 推荐：多重筛选减少数据量
const params: WooCommerceOrdersApiRequest = {
  status: 'completed',
  after: '2024-01-01T00:00:00',
  customer: 123
};
```

## 🛠️ 调试和测试

### 1. 测试API连接
```typescript
// 简单的连接测试
const testParams: WooCommerceOrdersApiRequest = {
  per_page: 1,
  page: 1
};
```

### 2. 检查数据格式
```typescript
// 获取详细数据用于调试
const debugParams: WooCommerceOrdersApiRequest = {
  context: 'edit',  // 获取更详细的数据
  include: '123',   // 只获取一个订单
  dp: 4             // 4位小数精度
};
```

## 📞 前端调用示例

```typescript
// React/Vue 组件中的使用
async function fetchWooCommerceOrders(filters: WooCommerceOrdersApiRequest) {
  const queryString = new URLSearchParams(
    Object.entries(filters).reduce((acc, [key, value]) => {
      if (value !== undefined && value !== null) {
        acc[key] = String(value);
      }
      return acc;
    }, {} as Record<string, string>)
  ).toString();
  
  const response = await fetch(`/api/woocommerce/orders?${queryString}`);
  return response.json();
}

// 使用示例
const orders = await fetchWooCommerceOrders({
  status: 'processing',
  after: '2024-01-01T00:00:00',
  per_page: 50
});
```

---

> 💡 **提示**：所有时间参数都应使用 ISO8601 格式 (`YYYY-MM-DDTHH:mm:ss`)，WooCommerce 会自动处理时区转换。

> 📖 **参考文档**：完整的参数说明请查看 [WooCommerce REST API 官方文档](https://woocommerce.github.io/woocommerce-rest-api-docs/?shell#orders)。


