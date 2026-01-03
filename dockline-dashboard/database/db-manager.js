const mysql = require('mysql2/promise');
const { Client } = require('pg');
const fs = require('fs-extra');
const path = require('path');
const { execSync, exec } = require('child_process');

class DatabaseManager {
    constructor(config) {
        this.config = config;
        this.connections = new Map();
        this.queryHistory = [];
        this.performanceStats = {
            mysql: { connections: 0, queries: 0, avgResponseTime: 0 },
            postgresql: { connections: 0, queries: 0, avgResponseTime: 0 }
        };
    }

    // MySQL Connection Management
    async getMySQLConnection() {
        try {
            if (!this.connections.has('mysql') || this.connections.get('mysql')._closing) {
                const connection = await mysql.createConnection({
                    host: 'localhost',
                    port: 3306,
                    user: 'root',
                    password: '',
                    database: 'information_schema',
                    multipleStatements: true,
                    acquireTimeout: 10000,
                    timeout: 30000
                });
                
                this.connections.set('mysql', connection);
                this.performanceStats.mysql.connections++;
            }
            return this.connections.get('mysql');
        } catch (error) {
            throw new Error(`MySQL connection failed: ${error.message}`);
        }
    }

    // PostgreSQL Connection Management
    async getPostgreSQLConnection() {
        try {
            if (!this.connections.has('postgresql')) {
                const client = new Client({
                    host: 'localhost',
                    port: 5432,
                    user: 'postgres',
                    password: '',
                    database: 'postgres',
                    connectionTimeoutMillis: 10000,
                    query_timeout: 30000
                });
                
                await client.connect();
                this.connections.set('postgresql', client);
                this.performanceStats.postgresql.connections++;
            }
            return this.connections.get('postgresql');
        } catch (error) {
            throw new Error(`PostgreSQL connection failed: ${error.message}`);
        }
    }

    // Execute Query with Performance Tracking
    async executeQuery(database, query, params = []) {
        const startTime = Date.now();
        let result = null;
        let error = null;

        try {
            if (database === 'mysql') {
                const connection = await this.getMySQLConnection();
                const [rows, fields] = await connection.execute(query, params);
                result = { rows: Array.isArray(rows) ? rows : [rows], fields, affectedRows: rows.affectedRows || 0 };
            } else if (database === 'postgresql') {
                const client = await getPostgreSQLConnection();
                const res = await client.query(query, params);
                result = { rows: res.rows, fields: res.fields, affectedRows: res.rowCount || 0 };
            }

            const responseTime = Date.now() - startTime;
            this.performanceStats[database].queries++;
            this.performanceStats[database].avgResponseTime = 
                (this.performanceStats[database].avgResponseTime + responseTime) / 2;

            // Log query history
            this.queryHistory.unshift({
                id: Date.now(),
                database,
                query: query.substring(0, 200) + (query.length > 200 ? '...' : ''),
                timestamp: new Date().toISOString(),
                responseTime,
                success: true,
                affectedRows: result.affectedRows
            });

            return result;
        } catch (err) {
            error = err;
            const responseTime = Date.now() - startTime;
            
            // Log failed query
            this.queryHistory.unshift({
                id: Date.now(),
                database,
                query: query.substring(0, 200) + (query.length > 200 ? '...' : ''),
                timestamp: new Date().toISOString(),
                responseTime,
                success: false,
                error: err.message
            });

            throw err;
        } finally {
            // Keep only last 100 queries
            if (this.queryHistory.length > 100) {
                this.queryHistory = this.queryHistory.slice(0, 100);
            }
        }
    }

    // Get Database List
    async getDatabases(dbType) {
        try {
            if (dbType === 'mysql') {
                const result = await this.executeQuery('mysql', 'SHOW DATABASES');
                return result.rows
                    .filter(row => !['information_schema', 'performance_schema', 'mysql', 'sys'].includes(row.Database))
                    .map(row => ({
                        name: row.Database,
                        type: 'mysql',
                        size: 0, // TODO: Calculate size
                        tables: 0 // TODO: Count tables
                    }));
            } else if (dbType === 'postgresql') {
                const result = await this.executeQuery('postgresql', 
                    `SELECT datname as name FROM pg_database 
                     WHERE datistemplate = false AND datname NOT IN ('postgres', 'template0', 'template1')`);
                return result.rows.map(row => ({
                    name: row.name,
                    type: 'postgresql',
                    size: 0,
                    tables: 0
                }));
            }
        } catch (error) {
            throw new Error(`Failed to get databases: ${error.message}`);
        }
    }

    // Get Tables for Database
    async getTables(dbType, database) {
        try {
            if (dbType === 'mysql') {
                await this.executeQuery('mysql', `USE \`${database}\``);
                const result = await this.executeQuery('mysql', 'SHOW TABLES');
                const tableKey = `Tables_in_${database}`;
                return result.rows.map(row => ({
                    name: row[tableKey],
                    type: 'table',
                    engine: 'InnoDB', // TODO: Get actual engine
                    rows: 0, // TODO: Get row count
                    size: '0 KB'
                }));
            } else if (dbType === 'postgresql') {
                const result = await this.executeQuery('postgresql', 
                    `SELECT tablename as name FROM pg_tables WHERE schemaname = 'public'`);
                return result.rows.map(row => ({
                    name: row.name,
                    type: 'table',
                    rows: 0,
                    size: '0 KB'
                }));
            }
        } catch (error) {
            throw new Error(`Failed to get tables: ${error.message}`);
        }
    }

    // Get Table Structure
    async getTableStructure(dbType, database, tableName) {
        try {
            if (dbType === 'mysql') {
                await this.executeQuery('mysql', `USE \`${database}\``);
                const result = await this.executeQuery('mysql', `DESCRIBE \`${tableName}\``);
                return result.rows.map(row => ({
                    field: row.Field,
                    type: row.Type,
                    null: row.Null === 'YES',
                    key: row.Key,
                    default: row.Default,
                    extra: row.Extra
                }));
            } else if (dbType === 'postgresql') {
                const result = await this.executeQuery('postgresql', `
                    SELECT column_name as field, data_type as type, is_nullable as null_allowed,
                           column_default as default_value
                    FROM information_schema.columns 
                    WHERE table_name = $1 AND table_schema = 'public'
                    ORDER BY ordinal_position`, [tableName]);
                return result.rows.map(row => ({
                    field: row.field,
                    type: row.type,
                    null: row.null_allowed === 'YES',
                    default: row.default_value
                }));
            }
        } catch (error) {
            throw new Error(`Failed to get table structure: ${error.message}`);
        }
    }

    // Backup Database
    async backupDatabase(dbType, database) {
        const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
        const backupDir = path.join(this.config.docklinePath, 'backups', 'database');
        await fs.ensureDir(backupDir);

        try {
            if (dbType === 'mysql') {
                const filename = `${database}_mysql_${timestamp}.sql`;
                const filepath = path.join(backupDir, filename);
                const mysqldumpPath = path.join(this.config.docklinePath, 'mysql', 'bin', 'mysqldump.exe');
                
                execSync(`"${mysqldumpPath}" -u root --single-transaction --routines --triggers ${database} > "${filepath}"`, 
                    { stdio: 'pipe' });
                
                const stats = await fs.stat(filepath);
                return {
                    success: true,
                    filename,
                    filepath,
                    size: stats.size,
                    timestamp
                };
            } else if (dbType === 'postgresql') {
                const filename = `${database}_postgresql_${timestamp}.sql`;
                const filepath = path.join(backupDir, filename);
                const pgDumpPath = path.join(this.config.docklinePath, 'postgresql', 'bin', 'pg_dump.exe');
                
                execSync(`"${pgDumpPath}" -U postgres -h localhost -p 5432 ${database} > "${filepath}"`, 
                    { stdio: 'pipe' });
                
                const stats = await fs.stat(filepath);
                return {
                    success: true,
                    filename,
                    filepath,
                    size: stats.size,
                    timestamp
                };
            }
        } catch (error) {
            throw new Error(`Backup failed: ${error.message}`);
        }
    }

    // Restore Database
    async restoreDatabase(dbType, database, backupFilePath) {
        try {
            if (dbType === 'mysql') {
                const mysqlPath = path.join(this.config.docklinePath, 'mysql', 'bin', 'mysql.exe');
                execSync(`"${mysqlPath}" -u root ${database} < "${backupFilePath}"`, { stdio: 'pipe' });
            } else if (dbType === 'postgresql') {
                const psqlPath = path.join(this.config.docklinePath, 'postgresql', 'bin', 'psql.exe');
                execSync(`"${psqlPath}" -U postgres -h localhost -p 5432 -d ${database} < "${backupFilePath}"`, 
                    { stdio: 'pipe' });
            }
            return { success: true, message: 'Database restored successfully' };
        } catch (error) {
            throw new Error(`Restore failed: ${error.message}`);
        }
    }

    // Get Database Users
    async getDatabaseUsers(dbType) {
        try {
            if (dbType === 'mysql') {
                const result = await this.executeQuery('mysql', 
                    `SELECT User, Host, authentication_string as password_hash 
                     FROM mysql.user WHERE User != ''`);
                return result.rows.map(row => ({
                    username: row.User,
                    host: row.Host,
                    hasPassword: !!row.password_hash
                }));
            } else if (dbType === 'postgresql') {
                const result = await this.executeQuery('postgresql', 
                    `SELECT usename as username, usesuper as is_superuser, 
                            usecreatedb as can_create_db FROM pg_user`);
                return result.rows.map(row => ({
                    username: row.username,
                    isSuperuser: row.is_superuser,
                    canCreateDB: row.can_create_db
                }));
            }
        } catch (error) {
            throw new Error(`Failed to get users: ${error.message}`);
        }
    }

    // Create Database User
    async createUser(dbType, username, password, privileges = []) {
        try {
            if (dbType === 'mysql') {
                await this.executeQuery('mysql', 
                    `CREATE USER '${username}'@'localhost' IDENTIFIED BY '${password}'`);
                
                if (privileges.length > 0) {
                    const privString = privileges.join(', ');
                    await this.executeQuery('mysql', 
                        `GRANT ${privString} ON *.* TO '${username}'@'localhost'`);
                }
                
                await this.executeQuery('mysql', 'FLUSH PRIVILEGES');
            } else if (dbType === 'postgresql') {
                await this.executeQuery('postgresql', 
                    `CREATE USER ${username} WITH PASSWORD '${password}'`);
                
                if (privileges.includes('CREATEDB')) {
                    await this.executeQuery('postgresql', `ALTER USER ${username} CREATEDB`);
                }
                if (privileges.includes('SUPERUSER')) {
                    await this.executeQuery('postgresql', `ALTER USER ${username} SUPERUSER`);
                }
            }
            
            return { success: true, message: `User ${username} created successfully` };
        } catch (error) {
            throw new Error(`Failed to create user: ${error.message}`);
        }
    }

    // Get Performance Statistics
    getPerformanceStats() {
        return {
            ...this.performanceStats,
            queryHistory: this.queryHistory.slice(0, 20), // Last 20 queries
            connections: {
                mysql: this.connections.has('mysql') ? 'Connected' : 'Disconnected',
                postgresql: this.connections.has('postgresql') ? 'Connected' : 'Disconnected'
            }
        };
    }

    // Export Data
    async exportData(dbType, database, table, format = 'csv') {
        try {
            const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
            const exportDir = path.join(this.config.docklinePath, 'exports');
            await fs.ensureDir(exportDir);

            if (dbType === 'mysql') {
                await this.executeQuery('mysql', `USE \`${database}\``);
                const result = await this.executeQuery('mysql', `SELECT * FROM \`${table}\``);
                
                if (format === 'csv') {
                    const filename = `${table}_${timestamp}.csv`;
                    const filepath = path.join(exportDir, filename);
                    
                    if (result.rows.length > 0) {
                        const headers = Object.keys(result.rows[0]).join(',');
                        const rows = result.rows.map(row => 
                            Object.values(row).map(val => `"${val}"`).join(',')
                        ).join('\n');
                        
                        await fs.writeFile(filepath, headers + '\n' + rows);
                    }
                    
                    return { success: true, filename, filepath };
                }
            }
        } catch (error) {
            throw new Error(`Export failed: ${error.message}`);
        }
    }

    // Close Connections
    async closeConnections() {
        for (const [name, connection] of this.connections.entries()) {
            try {
                if (name === 'mysql') {
                    await connection.end();
                } else if (name === 'postgresql') {
                    await connection.end();
                }
            } catch (error) {
                console.error(`Error closing ${name} connection:`, error);
            }
        }
        this.connections.clear();
    }
}

module.exports = DatabaseManager;