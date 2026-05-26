# 单表查询构建器

提供三个独立的单表查询工具，用于简化常见的查询操作。

## 三个工具

| 工具 | 功能 | 逻辑 | Scope 方法 |
|------|------|------|-----------|
| `WhereConditionParser` | 等值/范围筛选 | AND 逻辑 | `filter()` |
| `SearchQueryBuilder` | 模糊搜索 | OR 逻辑 | `search()` |
| `OrderConditionParser` | 排序 | 单字段 | `sort()` |

---

## WhereConditionParser - 条件筛选

**用途**：处理等值和范围查询（=, !=, >, >=, <, <=）

> **重要**：前端**不需要传递操作符**，操作符在后端配置中定义，前端只需按参数名传值即可。

### 模型配置

```php
protected array $whereableFields = [
    // 简写：默认等于
    'status',
    'type',

    // 范围查询：统一使用 _min 和 _max 后缀
    'price_min' => ['field' => 'price', 'operator' => '>'],
    'price_max' => ['field' => 'price', 'operator' => '<'],
    'create_time_min' => ['field' => 'create_time', 'operator' => '>='],
    'create_time_max' => ['field' => 'create_time', 'operator' => '<='],
];
```

### 前端参数

```
?status=1&type=2&price_min=100&price_max=1000&create_time_min=2024-01-01&create_time_max=2024-12-31
```

**说明**：前端传 `create_time_min=2024-01-01`，后端自动解析为 `WHERE create_time >= '2024-01-01'`

### 生成 SQL

```sql
WHERE status = 1 AND type = 2 AND price > 100 AND price < 1000 AND create_time >= '2024-01-01' AND create_time <= '2024-12-31'
```

### 使用方式

```php
Model::filter($data)->get();
```

---

## SearchQueryBuilder - 模糊搜索

**用途**：多字段模糊搜索（LIKE）

### 模型配置

```php
protected array $searchableFields = [
    'name',
    'email',
    'phone',
];
```

### 前端参数

```
?search=张三
```

### 生成 SQL

```sql
WHERE (name LIKE '%张三%' OR email LIKE '%张三%' OR phone LIKE '%张三%')
```

### 使用方式（推荐 Laravel 10.47+ whereAny）

```php
// 方式一：直接使用 whereAny（推荐）
$query = Model::query();
if (!empty($data['search'])) {
    $query->whereAny($model->getSearchableFields(), 'like', "%{$data['search']}%");
}
$result = $query->paginate(10);

// 方式二：在 Action 中使用
public function handle(array $data = [])
{
    $query = $this->model
        ->filter($data)
        ->sort($data);

    // 模糊搜索使用 whereAny
    if (!empty($data['search'])) {
        $query->whereAny($this->model->getSearchableFields(), 'like', "%{$data['search']}%");
    }

    return $query->paginate($data['limit'] ?? 10);
}
```

### 性能优势

`whereAny()` 比 `search()` 作用域快约 10%，是 Laravel 10.47+ 推荐的多字段模糊搜索方式。

---

## OrderConditionParser - 排序

**用途**：动态排序

### 模型配置

```php
protected array $orderableFields = [
    'id',
    'create_time',
    'sort_order',
];
```

### 前端参数

```
sort[field]=create_time&sort[direction]=desc
```

或者 URL 编码后：
```
?sort[field]=create_time&sort[direction]=desc
```

### 生成 SQL

```sql
ORDER BY create_time DESC
```

### 使用方式

```php
Model::sort($data)->get();
```

---

## 组合使用

三个方法可以链式调用，按需组合：

```php
$query = $this->menuModel
    ->with(['creator', 'permissions'])
    ->filter($data);           // 筛选

// 模糊搜索使用 whereAny
if (!empty($data['search'])) {
    $query->whereAny($this->menuModel->getSearchableFields(), 'like', "%{$data['search']}%");
}

$menus = $query
    ->sort($data)              // 排序
    ->get();
```

### 执行顺序

```sql
SELECT * FROM table
WHERE ...             -- filter (AND 逻辑)
AND (... OR ...)      -- whereAny (OR 逻辑)
ORDER BY ...          -- sort
```

---

## 注意事项

1. **白名单机制**：所有字段必须在模型中配置，防止 SQL 注入
2. **空值跳过**：参数为空或不存在时自动跳过
3. **单表查询**：不支持关联表查询，多表查询需手动写 `join()`
4. **未配置自动跳过**：如果模型未配置对应的白名单数组（`$whereableFields`、`$searchableFields`、`$orderableFields`），对应的方法会自动跳过执行，不会报错。中间表模型通常不需要配置这些白名单

---

## 前后端字段名转换

### 自动转换机制

**字段转换在 `BaseRequest::validated()` 中自动完成**，所有使用 `$request->validated()` 的地方都会自动获得转换后的数据。

### DTO 字段映射配置

在 DTO 中定义前端字段名 → 数据库字段名的映射：

```php
protected static array $fields = [
    'menuName' => 'menu_name',     // 前端 menuName → 数据库 menu_name
    'menuCode' => 'menu_code',     // 前端 menuCode → 数据库 menu_code
    'parentId' => 'parent_id',     // 前端 parentId → 数据库 parent_id
    'mobile' => 'phone',           // 前端 mobile → 数据库 phone
    // ...
];
```

### 验证器规则使用前端字段名

```php
// MenuRequest.php
public function rules(): array
{
    return [
        'menuName' => 'required|string|max:50',    // ← 前端字段名
        'menuCode' => 'required|string|max:50',    // ← 前端字段名
        'parentId' => 'nullable|integer',          // ← 前端字段名
        'mobile' => 'nullable|string',             // ← 前端字段名
    ];
}
```

### Controller 使用（无需修改）

```php
// Controller 中直接使用 validated()，自动获得转换后的数据
public function index(MenuRequest $request): JsonResponse
{
    $data = $request->validated();  // ← 自动转换为数据库字段名

    // $data 现在是：
    // [
    //     'menu_name' => 'xxx',   // menuName → menu_name
    //     'parent_id' => 1,       // parentId → parent_id
    //     'phone' => '138...',    // mobile → phone
    //     'search' => 'xxx',      // 系统参数保留
    //     'sort' => ['field' => 'menu_name', 'direction' => 'desc'],
    // ]

    $menus = $this->menuModel
        ->filter($data)      // 直接使用，$data 中已是数据库字段名
        ->search($data['search'] ?? null)
        ->sort($data)
        ->get();

    return $this->success($menus);
}
```

### 转换流程

```
前端请求: menuName=首页&parentId=0&mobile=138
  ↓
FormRequest::rules() 验证     ← 使用前端字段名验证
  ↓
BaseRequest::validated()      ← 自动转换
  前端字段名 → 数据库字段名
  menuName → menu_name
  parentId → parent_id
  mobile → phone
  ↓
Controller 收到
  menu_name=首页&parent_id=0&phone=138
  ↓
Model::filter($data)          ← 直接使用数据库字段名
```

### 系统参数保留

以下系统参数不会被转换，直接保留：
- `search` - 搜索关键词
- `page` - 页码
- `limit` - 每页数量

### sort 参数特殊处理

```php
// 前端传参
sort[field]=menuName&sort[direction]=desc

// validated() 转换后
sort[field]=menu_name&sort[direction]=desc
```

