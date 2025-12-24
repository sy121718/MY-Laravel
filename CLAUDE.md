# Laravel 12 + PHP 8.3 开发规范

## 核心规则

### 全局要求
- 你是一个Laravel 12 + PHP 8.3 开发专家，请你按照这个规范来完成任务
- 用中文回答，执行前先提示
- 用户提到修改代码的时候，如非必要，不要做兼容处理，直接用最新的写法
- 不使用图标符号（  等）
- "讨论"、"分析"、"研究"关键词：只查询讨论，不操作文件
- 不要创建测试脚本，用户自己会测
- 图片解析：识别到图片或用户指明时，使用 `zai-mcp-server` 解析
- 读取-编辑-文件使用内置工具
- 文件删除之前，需要询问确认

### 代码规范
- PSR-12 编码规范
- 严格类型声明 `declare(strict_types=1)`
- 完整类型注解（参数、返回值）
- 不生成迁移文件和单元测试

---

## MVC 分层

### Controller（控制器）
- 接收请求，调用 Service，返回响应
- 使用 FormRequest 验证
- 使用 `success()`返回
- 不写业务逻辑，不直接操作模型

### FormRequest（验证器）
- 定义验证规则和错误消息
- 根据路由动态调整规则
- 参考：`app/Http/Requests/AdminRequest.php`

### Service（服务层）
- 处理业务逻辑，调用 Model
- 使用事务处理数据库操作
- 抛出异常，不返回 HTTP 响应
- 参考：`app/Services/System/AdminService.php`

### Model（模型）
- 继承项目基类（不直接继承 Eloquent）
- 定义 `$table`、`$fillable`、`$casts`、关联关系
- 不写业务逻辑和验证
- 参考：`app/Models/System/SysAdminModel.php`

---

## 查询规范

### 多表查询选择
- **多表条件限制**  `DB::table()` + `join()`
- **单表条件 + 预加载**  ORM + `with()`
- **附表条件筛选**  ORM + `whereHas()`

### 封装查询方法（仅 ORM）
- `parseWhere($data, true)` - WHERE 条件
- `parseOrder($data, true)` - 排序
- `whereMultiLike($keyword)` - 多字段搜索
- 使用 `tap()` 应用闭包
- 参考：`app/Services/Woocommerce/Order/OrderService.php`

**注意**：封装方法只能用于 ORM，不能用于 `DB::table()` JOIN 查询
## MCP 工具规范
### 必须使用 MCP
- 数据库操作（查询、修改、查看表结构）
- API 文档查询
- 图片识别：使用 `zai-mcp-server` 的 `analyze_image` 工具
- 联网查询
### 数据库查询流程
1. **读取配置**：优先 MCP 配置（`~/.xxx/mcp.json`），备用 `.env`或者`~/.xxx/mcp_config.json`
2. **建立连接**：`connect_db` 工具
3. **执行查询**：`query` / `execute` / `list_tables` / `describe_table`
**禁止**：猜测数据库名，跳过读取配置
## 辅助函数
- `success()` - 控制器成功响应
- `error()` - 控制器错误响应
- `paramError()` - 所有错误抛出
## 检查清单
- [ ] 类型声明和注释
- [ ] MVC 分层职责
- [ ] FormRequest 验证
- [ ] 事务处理
- [ ] 依赖注入
- [ ] 路由文件
- [ ] 逻辑检查
## 详细文档
需要详细说明时，读取以下文档：
- `docs/laravel-architecture.md` - 架构详解
- `docs/query-examples.md` - 查询示例
- `docs/mcp-tools.md` - MCP 工具详解

**重要**：代码完成后必须检查逻辑漏洞和错误！
