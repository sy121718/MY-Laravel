# WooCommerce 数据分析系统 - AI 助手规则

## 项目概述

**技术栈**: Laravel 12 + PHP 8.3 + MySQL + JWT + Vue
**数据库**: `base`

## 核心规范

### 代码规范
- **PHP**: 8.3+, **Laravel**: 12
- **编码**: PSR-12
- **类型**: 必须开启 `declare(strict_types=1);`，完整类型注解
- **测试**: 每个 Action 必须有完善的单元测试
- **批量操作**: ⚠️ 禁止批量操作（容易卡住），单个文件处理后验证再继续

### 架构：Service 层原子化拆解

**核心原则**：每个业务操作拆解为独立的 Action 类

```
app/Service/{模块}/
├── {子模块}/          # 按业务领域划分
│   ├── {Action}.php   # 独立 Action 类（如 Create.php, Update.php）
│   └── Dto/           # 数据传输对象
├── Logic/             # 复杂业务逻辑（>50 行时拆分）
└── Utils/             # 无状态工具方法
```

**各层职责**：

| 层级 | 职责 | 关键规则 |
|------|------|----------|
| **Controller** | 接收请求 → 调用 Action → 返回响应 | 使用 FormRequest 验证，用 `app()` 调用 Action |
| **Action** | 单一业务操作 | `handle()` 方法，用 `paramError()` 抛异常，写操作用 `DB::transaction` |
| **DTO** | 定义输入/输出结构 | 继承 `BaseDto`，复杂参数时使用 |
| **Model** | 数据定义 | 继承 `BaseModel`，利用基类工具 |

**Controller 调用 Action 标准写法**：

```php
use App\Service\Admin\Auth as AuthAction;

public function login(Request $request): JsonResponse
{
    $data = $request->validated();
    $result = app(AuthAction\Login::class)->handle($data);
    return $this->success($result, '登录成功');
}
```

**命名规范**：
- 别名：子模块名 + `Action` 后缀（如 `AuthAction`）
- 引用：`use App\Service\{模块}\{子模块} as {子模块}Action;`
- 调用：`app({别名}\{Action类名}::class)->handle($data)`

**禁止事项**：
- ❌ 禁止创建 `{模块}Service` 聚合类
- ❌ 禁止构造函数注入 Action
- ❌ 禁止直接 `new` 实例化 Action

## 数据库查询规范

**优先 Laravel 原生方法**：
- ✅ 单表：`where()`, `when()`, `whereHas()`
- ✅ 多字段模糊：`whereAny()` / `whereAll()` (Laravel 10.47+)
- ✅ 多表：`leftJoin()`, `join()` + `select()`
- ⚠️ 公共工具类（WhereConditionParser 等）：仅用于多主表复杂联合查询

**Model 查询白名单配置**：

```php
class SysAdminModel extends BaseModel
{
    // 精确过滤字段白名单（用于 filter 作用域）
    protected array $filterableFields = [
        'username', 'name', 'email', 'phone', 'status', 'is_admin',
    ];

    // 模糊搜索字段白名单（用于 whereAny）
    protected array $searchableFields = [
        'username', 'name', 'email', 'phone',
    ];

    // 排序字段白名单（用于 sort 作用域）
    protected array $orderableFields = [
        'id', 'username', 'name', 'email', 'status', 'create_time', 'update_time',
    ];

    // 获取可搜索字段白名单
    public function getSearchableFields(): array
    {
        return $this->searchableFields ?? [];
    }
}
```

**Action 查询标准写法**：

```php
public function handle(array $data = [])
{
    $search = $data['search'] ?? null;

    return $this->roleModel
        ->with(['creator', 'updater'])
        ->filter($data)           // 等值/范围筛选（AND 逻辑）
        ->when($search, fn($q) => $q->whereAny($this->roleModel->getSearchableFields(), 'like', "%{$search}%"))
        ->sort($data)            // 排序
        ->paginate($data['limit'] ?? 10, ['*'], 'page', $data['page'] ?? 1);
}
```

**关键要点**：
1. **白名单防护**：`filterableFields`、`searchableFields`、`orderableFields` 防止 SQL 注入
2. **提前处理空值**：`$search = $data['search'] ?? null;` 简化 `when()` 判断
3. **链式调用**：保持查询构建器的流畅性
4. **whereAny 性能最优**：多字段模糊搜索优先使用 Laravel 原生 `whereAny()`

```php
// 单条件动态查询
->when(isset($data['status']), fn($q) => $q->where('status', $data['status']))

// 多字段模糊搜索（推荐）- OR 逻辑
->when($search, fn($q) => $q->whereAny($model->getSearchableFields(), 'like', "%{$search}%"))

// 多字段 AND 逻辑
->whereAll(['field1', 'field2'], '=', $value)
```

**前后端字段名转换**：

字段转换在 `BaseRequest::validated()` 中自动完成，业务层只需处理数据库字段名。

```php
// DTO 配置：前端字段 → 数据库字段
protected static array $fields = [
    'menuName' => 'menu_name',  // 前端 camelCase → 数据库 snake_case
    'mobile' => 'phone',        // 字段名不同时映射
];

// 验证器：使用前端字段名验证
public function rules(): array
{
    return ['menuName' => 'required|string', 'mobile' => 'nullable'];
}

// Controller：直接使用 validated()
$data = $request->validated();  // 自动转换为数据库字段名
// $data = ['menu_name' => 'xxx', 'phone' => '138...']
```

**辅助函数**：
- `paramError($msg, $code=400)`: 抛业务异常
- `success($data, $msg)`: 返回 JSON 成功响应
- `currentUser($field)`: 获取当前用户

## MCP 工具与环境说明

**环境**: WSL Ubuntu - 部分操作可直接用 bash 命令

| 操作 | 推荐方式 |
|------|----------|
| 数据库查询/操作 | 优先 bash mysql 命令（直接快速） |
| 文件操作 | Read/Edit/Write 工具 |
| 代码搜索 | Grep/Glob 工具 |

**数据库配置** (`.env`)：
```bash
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=base
DB_USERNAME=root
DB_PASSWORD=root
```

**数据库操作示例**：
```bash
# 方式1：直接连接 MySQL（推荐）
mysql -h 127.0.0.1 -P 3306 -u root -p base
# 输入密码: root

# 查看表结构
DESCRIBE sys_admin;

# 执行查询
SELECT * FROM sys_admin WHERE id = 1;

# 方式2：使用 tinker（复杂查询时）
php artisan tinker
```

> **注意**: 配置修改直接编辑 `.env` 文件，不要每次都查找配置文件位置

## 执行流程

```
1. 探索阶段
   └─ 搜索现有代码（Service/Utils/Models），避免重复造轮子

2. 开发阶段
   ├─ DTO（定义字段映射：前端 → 数据库）
   ├─ Model（配置字段、关联、查询白名单）
   ├─ Request（使用前端字段名定义验证规则）
   ├─ Actions（GetList, Create, Update, Delete）
   └─ Controller（使用 $request->validated() 自动获取转换后数据）

3. 测试阶段
   ├─ 编写单元测试
   └─ 运行 php artisan test 确保通过

4. 下一模块
   └─ 重复上述流程
```

## 开发检查清单

- [ ] 结构：符合 Service/Action/Logic/Utils 结构
- [ ] 类型：开启 `strict_types=1`，完整类型注解
- [ ] 异常：使用 `paramError()` 而非 `throw new Exception`
- [ ] 事务：写操作用 `DB::transaction` 包裹
- [ ] 调用：Controller 用 `app()` + 命名空间别名
- [ ] 测试：模块完成后测试必须通过
