# 测试配置说明

## 目录结构

```
tests/
├── Unit/              # 单元测试（Unit Tests）
├── Feature/           # 功能测试（Feature Tests）
├── Listeners/         # 测试监听器（Test Listeners）
├── TestCase.php       # 测试基类
└── README.md          # 本文件
```

## 子目录说明

### Unit（单元测试）
- **用途**: 测试独立的类和方法，不涉及数据库或 HTTP 请求
- **测试对象**: Service 层、DTO、工具类等
- **特点**: 快速、独立、可并行运行
- **示例**:
  - `tests/Unit/Service/Menu/CreateTest.php` - 测试菜单创建 Service
  - `tests/Unit/Service/Role/GetListTest.php` - 测试角色列表查询 Service
  - `tests/Unit/Dto/Menu/MenuDataDtoTest.php` - 测试 Menu DTO 数据验证

### Feature（功能测试）
- **用途**: 测试完整的业务功能和端到端流程
- **测试对象**: API 接口、认证授权、安全漏洞等
- **特点**: 涉及数据库、HTTP 请求等完整链路
- **示例**:
  - `tests/Feature/Security/XssVulnerabilityTest.php` - XSS 安全测试
  - `tests/Feature/Security/SqlInjectionTest.php` - SQL 注入测试
  - `tests/Feature/Security/BypassAuthenticationTest.php` - 认证绕过测试

### Listeners（测试监听器）
- **用途**: PHPUnit 事件监听器，用于测试过程中的钩子
- **测试对象**: SQL 查询记录、性能分析等
- **特点**: 在测试执行期间自动触发
- **示例**:
  - `tests/Listeners/SqlQueryListener.php` - SQL 查询监听器
  - `tests/Listeners/record_sql.php` - SQL 记录脚本

## 配置概述

测试环境已配置为：
- ✅ **详细输出**：默认显示所有测试细节
- ✅ **独立日志**：测试日志独立存储，不污染生产日志
- ✅ **自动生成报告**：JUnit XML 和 TeamCity 格式

## 测试日志位置

```
storage/logs/test-results/
├── test-results.xml       # JUnit XML 格式（可用于 CI/CD）
├── teamcity.log           # TeamCity 格式（更易读）
└── testing-YYYY-MM-DD.log # 应用日志（按日轮动，保留7天）
```

## 运行测试

### 1. 使用便捷脚本（推荐）

```bash
# 运行所有测试
./test.sh

# 运行指定目录
./test.sh tests/Unit/Service/Menu/

# 运行指定文件
./test.sh tests/Unit/Service/Menu/CreateTest.php

# 运行指定方法
./test.sh tests/Unit/Service/Menu/CreateTest.php test_create_menu_success
```

### 2. 使用 Artisan 命令

```bash
# 运行所有测试
php artisan test

# 运行指定目录
php artisan test tests/Unit/Service/Menu/

# 运行指定文件
php artisan test tests/Unit/Service/Menu/CreateTest.php

# 运行指定方法（使用 --filter）
php artisan test tests/Unit/Service/Menu/CreateTest.php --filter test_create_menu_success

# 不生成覆盖率（更快）
php artisan test --no-coverage

# 显示详细输出（已默认开启）
php artisan test --verbose

# 停止在第一个失败
php artisan test --stop-on-failure

# 只运行上次失败的测试
php artisan test --rebuild
```

## 输出示例

```
PASS Tests\Unit\Service\Role\GetInfoTest
 ✓ handle success                                                       0.91s
 ✓ handle with nonexistent id throws exception                          0.61s
 ✓ handle with zero id throws exception                                 0.60s
 ✓ handle includes creator                                              0.75s
 ✓ handle includes menus                                                0.72s

Tests:    5 passed (13 assertions)
Duration: 3.70s
```

## 日志查看

### 查看 JUnit 报告
```bash
cat storage/logs/test-results/test-results.xml
```

### 查看 TeamCity 日志
```bash
cat storage/logs/test-results/teamcity.log
```

### 查看应用日志
```bash
# 今天的日志
cat storage/logs/testing-$(date +%Y-%m-%d).log

# 昨天的日志
cat storage/logs/testing-$(date -d yesterday +%Y-%m-%d).log
```

## 配置文件

| 文件 | 说明 |
|------|------|
| `phpunit.xml` | PHPUnit 配置（详细输出、日志路径） |
| `config/logging.php` | 日志配置（testing 通道） |
| `test.sh` | 便捷测试脚本 |

## 清理测试日志

```bash
# 删除所有测试日志
rm -rf storage/logs/test-results/*

# 删除 7 天前的应用日志
find storage/logs/testing-*.log -mtime +7 -delete
```

## IDE 集成

### PhpStorm
1. 右键点击测试文件
2. 选择 "Run [测试方法名]"
3. 查看结果面板

### VS Code
1. 安装 "PHPUnit" 扩展
2. 点击测试方法旁的绿色运行按钮
