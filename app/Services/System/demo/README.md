# MenuService DDD架构重构Demo

这个demo展示了如何将传统的MenuService按照DDD（领域驱动设计）架构进行重构。

## 目录结构

```
demo/
├── Actions/                          # 单一职责的动作类
│   ├── GetMenuTreeAction.php         # 获取菜单树
│   ├── CreateMenuAction.php          # 创建菜单
│   ├── UpdateMenuAction.php          # 更新菜单
│   └── BatchDeleteMenuAction.php     # 批量删除菜单
├── Processors/                       # 复杂业务逻辑处理器
│   ├── MenuPermissionProcessor.php    # 菜单权限处理（复杂验证逻辑）
│   └── MenuWorkflowProcessor.php      # 菜单工作流处理（复杂业务流程）
├── Repositories/                      # 数据访问层
│   ├── MenuRepositoryInterface.php   # 仓储接口
│   └── MenuRepository.php            # 仓储实现
├── DTO/                              # 数据传输对象
│   ├── MenuDTO.php                   # 菜单DTO
│   ├── MenuTreeDTO.php               # 菜单树DTO
│   └── BatchDeleteResultDTO.php      # 批量删除结果DTO
├── Controllers/                      # 控制器层（新增）
│   └── MenuController.php            # 菜单控制器
├── Requests/                         # 请求验证层（新增）
│   └── MenuRequest.php               # 菜单请求验证器
├── MenuServiceRefactored.php         # 重构后的主服务
└── README.md                         # 说明文档
```

## 架构优势对比

### 原始架构问题
```php
// 原始MenuService - 所有逻辑混在一起
class MenuService
{
    public function create(array $data): array
    {
        // 验证逻辑
        if (!$this->menuModel->isFieldUnique(['menu_code' => $data['menu_code']])) {
            paramError("菜单标识码 {$data['menu_code']} 已存在");
        }

        // 事务处理
        DB::beginTransaction();
        try {
            $menu = $this->menuModel->create($data);
            // 权限处理...
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return $menu->toArray();
    }
}
```

### 重构后架构优势
```php
// 重构后 - 职责分离，关注点单一
class MenuServiceRefactored
{
    public function create(array $data): MenuDTO
    {
        // 简单委托，逻辑在Action中
        return $this->createMenuAction->execute($data);
    }
}

// Action类 - 单一职责
class CreateMenuAction
{
    public function execute(array $data): MenuDTO
    {
        $this->validator->validateCreateData($data);  // 验证委托给专门的Processor

        DB::beginTransaction();
        try {
            $menu = $this->repository->create($data);  // 数据操作委托给Repository
            // ...
        } catch (\Exception $e) {
            // 错误处理
        }
    }
}
```

## 核心组件说明

### 1. Actions（动作层）
- **职责**：执行单一的业务操作，协调Repository和Model
- **优势**：职责单一，易于测试，可复用
- **示例**：`CreateMenuAction` 只负责创建菜单
- **设计**：简单操作直接使用Model，复杂操作使用Repository

### 2. Processors（处理器层）- 复杂业务逻辑
- **职责**：处理复杂的业务规则、工作流、跨Action的通用逻辑
- **优势**：复用复杂算法、统一业务规则、易于维护复杂逻辑
- **使用场景**：
  - 权限继承和复杂验证逻辑 → `MenuPermissionProcessor`
  - 多步骤的业务工作流 → `MenuWorkflowProcessor`
  - 跨多个Action的通用算法
- **对比简单验证**：
  - 简单验证（字段唯一性、必填字段）→ 直接在Action中使用Model
  - 复杂业务逻辑（权限继承、工作流状态管理）→ 使用Processor

### 3. Actions（动作层）- 2024年优化版
- **职责**：执行单一的业务操作，协调Repository、Model、Processor
- **优势**：职责单一，易于测试，可复用，避免过度封装
- **设计**：
  - 简单操作直接使用Model（parseWhere、isFieldUnique等）
  - 复杂操作使用Repository（事务、批量操作等）
  - 业务规则使用Processor（权限、工作流等）
- **示例**：`CreateMenuAction` 专门处理创建菜单，包含简单验证和复杂权限检查

### 4. Repositories（仓储层）- 2024年优化版
- **职责**：只处理复杂的数据操作，避免简单的方法转发
- **优势**：数据访问与业务逻辑分离，易于测试，避免过度封装
- **设计原则**：
  - Repository接口只定义核心数据操作方法
  - 不包装BaseModel已有的通用方法（parseWhere、parseOrder、buildTree等）
  - Action/Service层直接使用Model处理简单操作
- **示例**：`MenuRepository` 专注于复杂的查询和事务操作

### 4. DTOs（数据传输对象）
- **职责**：定义清晰的数据结构，前后端字段映射
- **优势**：类型安全，IDE友好，文档自明，字段解耦
- **示例**：`MenuDTO` 明确定义菜单数据结构，实现数据库字段与前端字段的转换

### 5. Controllers（控制器层） - 新增
- **职责**：接收HTTP请求，调用Service，返回HTTP响应
- **优势**：统一的响应格式，异常处理，DTO转换
- **示例**：`MenuController` 展示完整的DDD调用流程

### 6. Requests（请求验证层） - 2024年优化版
- **职责**：数据验证，字段转换，权限检查，DTO集成
- **优势**：前后端字段解耦，单一数据源，类型安全
- **示例**：`MenuRequest` 直接使用DTO，避免重复定义字段
- **核心创新**：`getValidatedDto()` 方法直接返回类型安全的DTO对象

## 使用对比

### 原始使用方式
```php
$menuService = new MenuService();
$result = $menuService->create($data); // 返回数组
```

### 重构后使用方式
```php
$menuService = new MenuServiceRefactored();
$result = $menuService->create($data); // 返回MenuDTO对象
$menuArray = $result->toArray();       // 可以转换为数组
```

### DTO与FormRequest集成方式（2024年推荐）
```php
// Controller中 - 最简洁的方式
public function create(MenuRequest $request)
{
    $menuDTO = $request->getValidatedDto();    // 直接获取类型安全的DTO
    $result = $this->menuService->createFromDTO($menuDTO);
    return success('创建成功', ['menu' => $result->toArray()]);
}

// vs 传统方式
public function createOld(MenuRequest $request)
{
    $data = $request->validated();             // 获取数组，需要手动处理字段转换
    $result = $this->menuService->create($data);
    return success('创建成功', $result);
}
```

## 测试优势

```php
// 原始测试 - 需要mock多个依赖
class MenuServiceTest extends TestCase
{
    public function testCreate()
    {
        $mockModel = $this->createMock(SysMenusModel::class);
        $mockPermission = $this->createMock(SysMenuPermissionModel::class);
        $service = new MenuService($mockModel, $mockPermission);
        // ... 复杂的mock设置
    }
}

// 重构后测试 - 每个组件可独立测试
class CreateMenuActionTest extends TestCase
{
    public function testCreate()
    {
        $mockRepository = $this->createMock(MenuRepositoryInterface::class);
        $mockModel = $this->createMock(SysMenusModel::class);
        $action = new CreateMenuAction($mockRepository, $mockModel);

        // 更清晰的测试逻辑
        $mockModel->expects($this->once())
                  ->method('isFieldUnique')
                  ->willReturn(true);
    }
}
```

## 完整调用流程 - 新增

现在demo包含了完整的Controller层调用流程：

### API端点
```
GET    /api/System/demo/menu/tree                    # 获取菜单树（演示MenuTreeDTO）
GET    /api/System/demo/menu/{id}                    # 获取菜单详情（演示MenuDTO）
POST   /api/System/demo/menu/create                  # 创建菜单（传统方式）
POST   /api/System/demo/menu/create-with-dto         # 创建菜单（DTO集成方式 - 推荐）
POST   /api/System/demo/menu/update                  # 更新菜单（传统方式）
POST   /api/System/demo/menu/update-with-dto         # 更新菜单（DTO集成方式 - 推荐）
POST   /api/System/demo/menu/batchDelete             # 批量删除（演示BatchDeleteResultDTO）
POST   /api/System/demo/menu/removePermission        # 移除权限（演示布尔返回）
GET    /api/System/demo/menu/list-as-array           # 向后兼容（演示数组返回）
GET    /api/System/demo/menu/demonstrate-dto         # DTO字段转换演示
GET    /api/System/demo/architecture-info            # 架构说明
```

### 调用流程示例
```php
// 1. Controller 接收请求
public function create(MenuRequest $request)
{
    try {
        // 2. FormRequest 验证数据
        $data = $request->validated();

        // 3. Service 处理业务逻辑
        $menuDTO = $this->menuService->create($data);

        // 4. DTO 转换为前端格式
        return success('创建成功', ['menu' => $menuDTO->toArray()]);

    } catch (\Exception $e) {
        return error('创建失败: ' . $e->getMessage());
    }
}
```

### 数据流转过程
```
前端请求 → FormRequest验证 → Service业务逻辑 → Action执行 → Repository数据操作 → DTO返回 → Controller响应 → 前端接收
```

## 2024年优化后的架构优势

这种优化后的DDD架构带来了以下优势：

1. **务实的设计**：避免了过度封装，简单操作直接用Model
2. **职责清晰**：Repository专注复杂操作，Model处理通用功能
3. **可维护性**：每个类职责单一，修改影响范围小
4. **可测试性**：每个组件可独立测试，依赖关系清晰
5. **可扩展性**：新增功能只需要新增对应的Action或Processor
6. **代码复用**：充分利用BaseModel的通用功能
7. **团队友好**：符合2024年Laravel社区最佳实践

## 架构对比

### 优化前（过度封装）：
```php
// Repository - 纯粹的转发
public function parseWhere(array $data): array
{
    return $this->menuModel->parseWhere($data);
}

// Action - 通过Repository调用
$conditions = $this->menuRepository->parseWhere($data);
```

### 优化后（务实设计）：
```php
// Action - 直接使用Model
$conditions = $this->menuModel->parseWhere($data);

// Repository - 专注复杂操作
public function createWithPermissions(array $data, array $permissions): Model
{
    // 复杂的事务性操作
}
```

## DTO与FormRequest集成的革命性优势

### 传统方式的问题
```php
// 在FormRequest中重复定义字段映射
class MenuRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'menuCode' => 'required|string',  // 前端字段
            'menuName' => 'required|string',  // 前端字段
            // ... 重复所有字段
        ];
    }

    public function validated(): array
    {
        $data = parent::validated();

        // 手动转换字段 - 容易出错！
        return [
            'menu_code' => $data['menuCode'],     // 转换为数据库字段
            'menu_name' => $data['menuName'],     // 转换为数据库字段
            // ... 转换所有字段
        ];
    }
}
```

### DTO集成方式的优势
```php
// MenuRequest - 零重复定义
class MenuRequest extends FormRequest
{
    public function getValidatedDto(): MenuDTO
    {
        $validated = $this->validated();

        // 直接使用DTO，字段映射自动完成
        return new MenuDTO(
            menu_code: $validated['menuCode'],  // 前端字段 -> DTO属性
            menu_name: $validated['menuName'],  // 自动映射
            // ...
        );
    }

    // 向后兼容
    public function validated(): array
    {
        return $this->getValidatedDto()->toArray();
    }
}

// Controller - 极简调用
public function create(MenuRequest $request)
{
    $menuDTO = $request->getValidatedDto();  // 类型安全，IDE提示完整
    $result = $this->menuService->createFromDTO($menuDTO);
    return success('创建成功', ['menu' => $result->toArray()]);
}
```

### 核心优势总结

1. **单一数据源** - 字段映射只在DTO中定义一次
2. **零重复** - FormRequest不再重复定义字段转换
3. **类型安全** - 从请求到响应全程强类型约束
4. **IDE友好** - 完整的自动补全和错误检查
5. **自动转换** - 前端camelCase自动转换为数据库snake_case
6. **向后兼容** - 仍然支持传统的validated()方式
7. **错误预防** - 编译时发现字段名错误，而不是运行时

### 实际开发体验对比

**传统方式容易出现的错误：**
```php
// 容易写错的字段映射
return [
    'menu_code' => $data['menuCode'],   // 正确
    'menu_name' => $data['menuname'],   // 错误！应该是menuName
    'parent_id' => $data['parentid'],   // 错误！应该是parentId
    // 运行时才发现错误
];
```

**DTO集成方式 - 错误在编译时就被发现：**
```php
// IDE会提示字段名错误，编译时就能发现
return new MenuDTO(
    menu_code: $validated['menuCode'],  // IDE提示正确
    menu_name: $validated['menuname'],  // IDE直接报错：字段不存在
    // 编译时就能修复错误
);
```

这个优化后的demo展示了**2024年Laravel DDD的最佳实践**：通过DTO与FormRequest的深度集成，实现了真正的类型安全和零重复开发体验，同时保持了架构的清晰性和可维护性。