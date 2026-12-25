<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Global OpenAPI definitions for the SecureCRM Lab REST API (v1).
 * Generated with: php artisan l5-swagger:generate
 */
#[OA\Info(
    version: '1.0.0',
    title: 'SecureCRM Lab API',
    description: 'RESTful JSON API for SecureCRM Lab, a deliberately vulnerable multi-tenant CRM for authorised security testing and education. This documents the secure baseline (v1) API. Authenticate with POST /api/v1/auth/login and send the returned token as a Bearer token.',
    contact: new OA\Contact(name: 'Azad Hussain', url: 'https://github.com/azadhussain16/securecrm-lab'),
    license: new OA\License(name: 'MIT', url: 'https://opensource.org/licenses/MIT'),
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'Local lab server')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', bearerFormat: 'Sanctum token')]
#[OA\Tag(name: 'Authentication', description: 'Token issue and revocation')]
#[OA\Tag(name: 'Users')]
#[OA\Tag(name: 'Organizations')]
#[OA\Tag(name: 'Clients')]
#[OA\Tag(name: 'Leads')]
#[OA\Tag(name: 'Opportunities')]
#[OA\Tag(name: 'Tasks')]
#[OA\Tag(name: 'Documents')]
#[OA\Tag(name: 'Reports')]
#[OA\Schema(
    schema: 'Error',
    properties: [new OA\Property(property: 'message', type: 'string', example: 'This action is unauthorized.')],
)]
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The email field is required.'),
        new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))),
    ],
)]
#[OA\Schema(
    schema: 'PaginationMeta',
    properties: [
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 7),
        new OA\Property(property: 'per_page', type: 'integer', example: 15),
        new OA\Property(property: 'total', type: 'integer', example: 101),
    ],
)]
#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'email', type: 'string', format: 'email'),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'job_title', type: 'string', nullable: true),
        new OA\Property(property: 'role', type: 'string', example: 'sales'),
        new OA\Property(property: 'role_label', type: 'string', example: 'Sales Executive'),
        new OA\Property(property: 'organization_id', type: 'integer', nullable: true),
        new OA\Property(property: 'is_active', type: 'boolean'),
        new OA\Property(property: 'last_login_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ],
)]
#[OA\Schema(
    schema: 'Organization',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'domain', type: 'string', nullable: true),
        new OA\Property(property: 'industry', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', nullable: true),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'website', type: 'string', nullable: true),
        new OA\Property(property: 'city', type: 'string', nullable: true),
        new OA\Property(property: 'country', type: 'string', nullable: true),
        new OA\Property(property: 'plan', type: 'string', enum: ['starter', 'professional', 'enterprise']),
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'trial', 'suspended']),
        new OA\Property(property: 'max_users', type: 'integer'),
    ],
)]
#[OA\Schema(
    schema: 'Client',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'client_code', type: 'string', example: 'CL-00001'),
        new OA\Property(property: 'company_name', type: 'string'),
        new OA\Property(property: 'industry', type: 'string', nullable: true),
        new OA\Property(property: 'website', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', nullable: true),
        new OA\Property(property: 'phone', type: 'string', nullable: true),
        new OA\Property(property: 'city', type: 'string', nullable: true),
        new OA\Property(property: 'country', type: 'string', nullable: true),
        new OA\Property(property: 'status', type: 'string', enum: ['prospect', 'active', 'inactive', 'churned']),
        new OA\Property(property: 'tier', type: 'string', enum: ['bronze', 'silver', 'gold', 'platinum']),
        new OA\Property(property: 'annual_revenue', type: 'number', nullable: true),
        new OA\Property(property: 'account_manager', type: 'object', nullable: true),
        new OA\Property(property: 'tax_id', type: 'string', nullable: true, description: 'Only for administrators, auditors and managers'),
        new OA\Property(property: 'credit_limit', type: 'number', nullable: true, description: 'Only for administrators, auditors and managers'),
    ],
)]
#[OA\Schema(
    schema: 'Lead',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'first_name', type: 'string'),
        new OA\Property(property: 'last_name', type: 'string'),
        new OA\Property(property: 'company_name', type: 'string', nullable: true),
        new OA\Property(property: 'email', type: 'string', nullable: true),
        new OA\Property(property: 'source', type: 'string'),
        new OA\Property(property: 'status', type: 'string'),
        new OA\Property(property: 'rating', type: 'string'),
        new OA\Property(property: 'estimated_value', type: 'number', nullable: true),
        new OA\Property(property: 'assigned_to', type: 'object', nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'Opportunity',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'name', type: 'string'),
        new OA\Property(property: 'amount', type: 'number'),
        new OA\Property(property: 'currency', type: 'string', example: 'AUD'),
        new OA\Property(property: 'discount_percent', type: 'number'),
        new OA\Property(property: 'net_amount', type: 'number'),
        new OA\Property(property: 'stage', type: 'string'),
        new OA\Property(property: 'probability', type: 'integer'),
        new OA\Property(property: 'approval_status', type: 'string'),
        new OA\Property(property: 'expected_close_date', type: 'string', format: 'date', nullable: true),
        new OA\Property(property: 'client', type: 'object', nullable: true),
        new OA\Property(property: 'owner', type: 'object', nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'Task',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'title', type: 'string'),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'priority', type: 'string'),
        new OA\Property(property: 'status', type: 'string'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'assigned_to', type: 'object', nullable: true),
        new OA\Property(property: 'related', type: 'object', nullable: true),
    ],
)]
#[OA\Schema(
    schema: 'Document',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'title', type: 'string'),
        new OA\Property(property: 'category', type: 'string'),
        new OA\Property(property: 'original_name', type: 'string'),
        new OA\Property(property: 'mime_type', type: 'string'),
        new OA\Property(property: 'extension', type: 'string'),
        new OA\Property(property: 'size', type: 'integer'),
        new OA\Property(property: 'visibility', type: 'string'),
        new OA\Property(property: 'download_url', type: 'string'),
    ],
)]
class OpenApiSpec
{
}
