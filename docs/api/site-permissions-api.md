# 网站权限管理接口文档

## 概述

本文档描述了WooCommerce网站权限管理相关的API接口，用于管理管理员对不同网站的访问权限。

**基础URL：** `/api/woocommerce/sites/permissions`

**认证方式：** JWT Token

**内容类型：** `application/json`

---

## 接口列表

### 1. 获取所有站点列表

获取所有启用状态的站点列表，用于权限分配时的站点选择。

**请求信息**
- **URL：** `GET /api/woocommerce/sites/permissions/allSites`
- **方法：** GET
- **认证：** 需要
- **权限：** 管理员权限

**请求参数**

无

**响应格式**

```json
{
    "success": true,
    "code": 200,
    "message": "获取所有站点成功",
    "data": [
        {
            "id": 1,
            "site_name": "主站点",
            "site_url": "https://example.com"
        },
        {
            "id": 2,
            "site_name": "测试站点",
            "site_url": "https://test.example.com"
        }
    ],
    "timestamp": 1762412160
}
```

**响应字段说明**

| 字段 | 类型 | 说明 |
|------|------|------|
| id | integer | 站点ID |
| site_name | string | 站点名称 |
| site_url | string | 站点URL |

---

### 2. 分配网站权限给管理员

将指定的网站权限分配给管理员，支持批量分配。如果权限已存在则更新，不存在则创建。

**请求信息**
- **URL：** `POST /api/woocommerce/sites/permissions/assign`
- **方法：** POST
- **认证：** 需要
- **权限：** 管理员权限

**请求参数**

```json
{
    "admin_id": 1,
    "site_ids": [1, 2, 3]
}
```

**参数说明**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| admin_id | integer | 是 | 管理员ID，必须存在于sys_admin表中 |
| site_ids | array | 是 | 站点ID数组，至少包含一个站点ID |
| site_ids.* | integer | 是 | 每个站点ID必须存在于woocommerce_site表中 |

**成功响应**

```json
{
    "success": true,
    "code": 200,
    "message": "分配网站权限成功",
    "data": true,
    "timestamp": 1762412160
}
```

**错误响应示例**

管理员不存在：
```json
{
    "success": false,
    "code": 400,
    "message": "管理员不存在",
    "data": null,
    "timestamp": 1762412160
}
```

站点ID不存在：
```json
{
    "success": false,
    "code": 400,
    "message": "站点ID不存在: 999, 888",
    "data": null,
    "timestamp": 1762412160
}
```

参数验证失败：
```json
{
    "success": false,
    "code": 422,
    "message": "The given data was invalid.",
    "data": {
        "admin_id": ["管理员ID不能为空"],
        "site_ids": ["站点ID列表不能为空"]
    },
    "timestamp": 1762412160
}
```

---

### 3. 删除管理员的网站权限

删除管理员的网站权限，支持删除指定站点权限或删除所有权限。

**请求信息**
- **URL：** `DELETE /api/woocommerce/sites/permissions/remove`
- **方法：** DELETE
- **认证：** 需要
- **权限：** 管理员权限

**请求参数**

删除指定站点权限：
```json
{
    "admin_id": 1,
    "site_ids": [1, 2]
}
```

删除所有站点权限：
```json
{
    "admin_id": 1
}
```

**参数说明**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| admin_id | integer | 是 | 管理员ID，必须存在于sys_admin表中 |
| site_ids | array | 否 | 站点ID数组，如果不提供则删除该管理员的所有网站权限 |
| site_ids.* | integer | 否 | 每个站点ID必须存在于woocommerce_site表中 |

**成功响应**

```json
{
    "success": true,
    "code": 200,
    "message": "成功删除 2 个网站权限",
    "data": 2,
    "timestamp": 1762412160
}
```

**错误响应示例**

管理员不存在：
```json
{
    "success": false,
    "code": 400,
    "message": "管理员不存在",
    "data": null,
    "timestamp": 1762412160
}
```

参数验证失败：
```json
{
    "success": false,
    "code": 422,
    "message": "The given data was invalid.",
    "data": {
        "admin_id": ["管理员ID不能为空"]
    },
    "timestamp": 1762412160
}
```

---

## 通用错误码

| 错误码 | 说明 | 描述 |
|--------|------|------|
| 200 | OK | 请求成功 |
| 400 | Bad Request | 请求参数错误或业务逻辑错误 |
| 401 | Unauthorized | 未授权访问，Token无效或过期 |
| 403 | Forbidden | 权限不足 |
| 404 | Not Found | 资源不存在 |
| 422 | Unprocessable Entity | 请求参数验证失败 |
| 500 | Internal Server Error | 服务器内部错误 |

---

## 数据库设计

### 相关表结构

**sys_admin_site (管理员站点权限表)**
```sql
CREATE TABLE `sys_admin_site` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL COMMENT '管理员ID',
  `site_id` int(11) NOT NULL COMMENT '站点ID',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_site` (`admin_id`,`site_id`),
  KEY `idx_admin_id` (`admin_id`),
  KEY `idx_site_id` (`site_id`)
) COMMENT='管理员站点权限关联表';
```

**woocommerce_site (WooCommerce站点表)**
```sql
CREATE TABLE `woocommerce_site` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(100) NOT NULL COMMENT '站点名称',
  `site_url` varchar(255) NOT NULL COMMENT '站点URL',
  `status` tinyint(1) DEFAULT 1 COMMENT '状态：1启用，0禁用',
  -- 其他字段...
  PRIMARY KEY (`id`)
) COMMENT='WooCommerce站点配置表';
```

---

## 使用示例

### JavaScript/Axios 示例

```javascript
// 1. 获取所有站点列表
async function getAllSites() {
    try {
        const response = await axios.get('/api/woocommerce/sites/permissions/allSites', {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });
        return response.data.data;
    } catch (error) {
        console.error('获取站点列表失败:', error.response.data);
        throw error;
    }
}

// 2. 分配网站权限
async function assignSitePermissions(adminId, siteIds) {
    try {
        const response = await axios.post('/api/woocommerce/sites/permissions/assign', {
            admin_id: adminId,
            site_ids: siteIds
        }, {
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });
        return response.data;
    } catch (error) {
        console.error('分配权限失败:', error.response.data);
        throw error;
    }
}

// 3. 删除网站权限
async function removeSitePermissions(adminId, siteIds = null) {
    try {
        const data = { admin_id: adminId };
        if (siteIds) {
            data.site_ids = siteIds;
        }
        
        const response = await axios.delete('/api/woocommerce/sites/permissions/remove', {
            data: data,
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });
        return response.data;
    } catch (error) {
        console.error('删除权限失败:', error.response.data);
        throw error;
    }
}
```

### PHP/cURL 示例

```php
// 1. 获取所有站点列表
function getAllSites($token) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'http://your-domain.com/api/woocommerce/sites/permissions/allSites',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ]
    ]);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($response, true);
}

// 2. 分配网站权限
function assignSitePermissions($token, $adminId, $siteIds) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'http://your-domain.com/api/woocommerce/sites/permissions/assign',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'admin_id' => $adminId,
            'site_ids' => $siteIds
        ]),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ]
    ]);
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($response, true);
}
```

---

## 注意事项

1. **权限控制**：所有接口都需要管理员权限，请确保在调用前验证用户权限
2. **数据一致性**：分配权限时使用了 `upsert` 操作，重复分配相同权限不会报错
3. **批量操作**：支持批量分配和删除，建议合理使用以提高操作效率
4. **事务安全**：删除操作使用了数据库事务，确保数据一致性
5. **缓存清理**：权限变更后可能需要清理相关缓存以确保权限立即生效
6. **错误处理**：请根据返回的错误码和错误信息进行适当的错误处理

---

## 更新日志

| 版本 | 日期 | 更新内容 |
|------|------|----------|
| 1.0.0 | 2025-11-06 | 初始版本，包含基础的网站权限管理功能 |

---

## 联系方式

如有问题或建议，请联系开发团队。
