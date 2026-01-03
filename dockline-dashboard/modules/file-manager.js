const fs = require('fs').promises;
const path = require('path');
const chokidar = require('chokidar');

class FileManager {
    constructor() {
        this.watchers = new Map();
        this.allowedExtensions = [
            '.js', '.html', '.css', '.json', '.txt', '.md', '.xml', '.yml', '.yaml',
            '.php', '.py', '.java', '.cpp', '.c', '.h', '.cs', '.ts', '.jsx', '.tsx',
            '.vue', '.sql', '.sh', '.bat', '.ps1', '.conf', '.ini', '.cfg', '.log'
        ];
        this.rootPaths = [
            path.join(process.cwd(), '..', 'htdocs'),
            path.join(process.cwd(), '..', 'php'),
            path.join(process.cwd(), '..', 'apache', 'conf'),
            path.join(process.cwd(), '..', 'mysql', 'bin'),
            path.join(process.cwd(), '..')
        ];
    }

    // Güvenlik kontrolleri
    isPathAllowed(filePath) {
        const normalizedPath = path.normalize(filePath);
        return this.rootPaths.some(rootPath => {
            const normalizedRoot = path.normalize(rootPath);
            return normalizedPath.startsWith(normalizedRoot);
        });
    }

    isExtensionAllowed(filePath) {
        const ext = path.extname(filePath).toLowerCase();
        return this.allowedExtensions.includes(ext) || ext === '';
    }

    // Dosya ağacını getir
    async getFileTree(dirPath = path.join(process.cwd(), '..', 'htdocs')) {
        try {
            if (!this.isPathAllowed(dirPath)) {
                throw new Error('Path not allowed');
            }

            const stats = await fs.stat(dirPath);
            const item = {
                name: path.basename(dirPath),
                path: dirPath,
                type: stats.isDirectory() ? 'directory' : 'file',
                size: stats.size,
                modified: stats.mtime,
                extension: path.extname(dirPath),
                children: []
            };

            if (stats.isDirectory()) {
                const items = await fs.readdir(dirPath);
                const children = await Promise.all(
                    items
                        .filter(name => !name.startsWith('.') && name !== 'node_modules')
                        .map(async (name) => {
                            const childPath = path.join(dirPath, name);
                            try {
                                return await this.getFileTree(childPath);
                            } catch (error) {
                                return null;
                            }
                        })
                );
                item.children = children.filter(child => child !== null);
            }

            return item;
        } catch (error) {
            console.error('Error getting file tree:', error);
            throw error;
        }
    }

    // Dosya içeriğini getir
    async readFile(filePath) {
        try {
            if (!this.isPathAllowed(filePath) || !this.isExtensionAllowed(filePath)) {
                throw new Error('File access denied');
            }

            const stats = await fs.stat(filePath);
            if (stats.size > 5 * 1024 * 1024) { // 5MB limit
                throw new Error('File too large');
            }

            const content = await fs.readFile(filePath, 'utf8');
            const extension = path.extname(filePath);
            
            return {
                content,
                path: filePath,
                name: path.basename(filePath),
                extension,
                size: stats.size,
                modified: stats.mtime,
                language: this.getLanguageFromExtension(extension)
            };
        } catch (error) {
            console.error('Error reading file:', error);
            throw error;
        }
    }

    // Dosyaya yaz
    async writeFile(filePath, content) {
        try {
            if (!this.isPathAllowed(filePath) || !this.isExtensionAllowed(filePath)) {
                throw new Error('File write access denied');
            }

            // Backup oluştur
            try {
                const backupPath = `${filePath}.backup.${Date.now()}`;
                await fs.copyFile(filePath, backupPath);
                
                // Eski backup dosyalarını temizle (5'ten fazla varsa)
                await this.cleanupBackups(filePath);
            } catch (backupError) {
                // Yeni dosyaysa backup hatası normal
            }

            await fs.writeFile(filePath, content, 'utf8');
            
            return {
                success: true,
                path: filePath,
                size: Buffer.byteLength(content, 'utf8'),
                modified: new Date()
            };
        } catch (error) {
            console.error('Error writing file:', error);
            throw error;
        }
    }

    // Yeni dosya oluştur
    async createFile(dirPath, fileName, content = '') {
        try {
            const filePath = path.join(dirPath, fileName);
            
            if (!this.isPathAllowed(filePath) || !this.isExtensionAllowed(filePath)) {
                throw new Error('File creation denied');
            }

            // Dosya zaten varsa hata ver
            try {
                await fs.access(filePath);
                throw new Error('File already exists');
            } catch (error) {
                if (error.code !== 'ENOENT') throw error;
            }

            await fs.writeFile(filePath, content, 'utf8');
            
            return {
                success: true,
                path: filePath,
                name: fileName
            };
        } catch (error) {
            console.error('Error creating file:', error);
            throw error;
        }
    }

    // Klasör oluştur
    async createDirectory(dirPath, folderName) {
        try {
            const folderPath = path.join(dirPath, folderName);
            
            if (!this.isPathAllowed(folderPath)) {
                throw new Error('Directory creation denied');
            }

            await fs.mkdir(folderPath, { recursive: false });
            
            return {
                success: true,
                path: folderPath,
                name: folderName
            };
        } catch (error) {
            console.error('Error creating directory:', error);
            throw error;
        }
    }

    // Dosya/klasör sil
    async deleteItem(itemPath) {
        try {
            if (!this.isPathAllowed(itemPath)) {
                throw new Error('Delete access denied');
            }

            const stats = await fs.stat(itemPath);
            
            if (stats.isDirectory()) {
                await fs.rmdir(itemPath, { recursive: true });
            } else {
                // Silmeden önce backup oluştur
                const backupPath = `${itemPath}.deleted.${Date.now()}`;
                await fs.copyFile(itemPath, backupPath);
                await fs.unlink(itemPath);
            }
            
            return {
                success: true,
                path: itemPath
            };
        } catch (error) {
            console.error('Error deleting item:', error);
            throw error;
        }
    }

    // Dosya/klasör yeniden adlandır
    async renameItem(oldPath, newName) {
        try {
            if (!this.isPathAllowed(oldPath)) {
                throw new Error('Rename access denied');
            }

            const dir = path.dirname(oldPath);
            const newPath = path.join(dir, newName);
            
            if (!this.isPathAllowed(newPath)) {
                throw new Error('New name not allowed');
            }

            await fs.rename(oldPath, newPath);
            
            return {
                success: true,
                oldPath,
                newPath,
                newName
            };
        } catch (error) {
            console.error('Error renaming item:', error);
            throw error;
        }
    }

    // Dosya ara
    async searchFiles(rootPath, query, options = {}) {
        try {
            if (!this.isPathAllowed(rootPath)) {
                throw new Error('Search path not allowed');
            }

            const results = [];
            const searchOptions = {
                caseSensitive: options.caseSensitive || false,
                wholeWord: options.wholeWord || false,
                regex: options.regex || false,
                includeContent: options.includeContent || false
            };

            await this.searchInDirectory(rootPath, query, searchOptions, results);
            
            return results;
        } catch (error) {
            console.error('Error searching files:', error);
            throw error;
        }
    }

    // Dizinde arama yap (recursive)
    async searchInDirectory(dirPath, query, options, results) {
        try {
            const items = await fs.readdir(dirPath);
            
            for (const item of items) {
                if (item.startsWith('.') || item === 'node_modules') continue;
                
                const itemPath = path.join(dirPath, item);
                const stats = await fs.stat(itemPath);
                
                if (stats.isDirectory()) {
                    await this.searchInDirectory(itemPath, query, options, results);
                } else if (this.isExtensionAllowed(itemPath)) {
                    // Dosya adında ara
                    if (this.matchText(item, query, options)) {
                        results.push({
                            type: 'filename',
                            path: itemPath,
                            name: item,
                            line: 0,
                            match: item
                        });
                    }
                    
                    // Dosya içeriğinde ara
                    if (options.includeContent) {
                        try {
                            const content = await fs.readFile(itemPath, 'utf8');
                            const lines = content.split('\n');
                            
                            lines.forEach((line, index) => {
                                if (this.matchText(line, query, options)) {
                                    results.push({
                                        type: 'content',
                                        path: itemPath,
                                        name: item,
                                        line: index + 1,
                                        match: line.trim(),
                                        context: this.getContextLines(lines, index, 2)
                                    });
                                }
                            });
                        } catch (readError) {
                            // İçerik okunamayan dosyaları atla
                        }
                    }
                }
            }
        } catch (error) {
            // Erişim hatalarını atla
        }
    }

    // Metin eşleştirme
    matchText(text, query, options) {
        let searchText = options.caseSensitive ? text : text.toLowerCase();
        let searchQuery = options.caseSensitive ? query : query.toLowerCase();
        
        if (options.regex) {
            try {
                const regex = new RegExp(searchQuery, options.caseSensitive ? '' : 'i');
                return regex.test(searchText);
            } catch (error) {
                return false;
            }
        }
        
        if (options.wholeWord) {
            const regex = new RegExp(`\\b${searchQuery}\\b`, options.caseSensitive ? '' : 'i');
            return regex.test(searchText);
        }
        
        return searchText.includes(searchQuery);
    }

    // Context satırlarını getir
    getContextLines(lines, targetIndex, contextSize) {
        const start = Math.max(0, targetIndex - contextSize);
        const end = Math.min(lines.length - 1, targetIndex + contextSize);
        
        return lines.slice(start, end + 1).map((line, index) => ({
            number: start + index + 1,
            content: line,
            isMatch: start + index === targetIndex
        }));
    }

    // Backup temizliği
    async cleanupBackups(filePath) {
        try {
            const dir = path.dirname(filePath);
            const baseName = path.basename(filePath);
            const items = await fs.readdir(dir);
            
            const backups = items
                .filter(item => item.startsWith(`${baseName}.backup.`))
                .map(item => ({
                    name: item,
                    path: path.join(dir, item),
                    time: parseInt(item.split('.').pop())
                }))
                .sort((a, b) => b.time - a.time);
            
            // 5'ten fazla backup varsa eskilerini sil
            if (backups.length > 5) {
                const toDelete = backups.slice(5);
                for (const backup of toDelete) {
                    await fs.unlink(backup.path);
                }
            }
        } catch (error) {
            // Backup temizleme hataları critical değil
        }
    }

    // Dosya uzantısından dil belirle
    getLanguageFromExtension(ext) {
        const languageMap = {
            '.js': 'javascript',
            '.ts': 'typescript',
            '.jsx': 'javascript',
            '.tsx': 'typescript',
            '.html': 'html',
            '.htm': 'html',
            '.css': 'css',
            '.scss': 'scss',
            '.sass': 'sass',
            '.less': 'less',
            '.json': 'json',
            '.xml': 'xml',
            '.php': 'php',
            '.py': 'python',
            '.java': 'java',
            '.cpp': 'cpp',
            '.c': 'c',
            '.cs': 'csharp',
            '.h': 'c',
            '.sql': 'sql',
            '.md': 'markdown',
            '.yml': 'yaml',
            '.yaml': 'yaml',
            '.sh': 'shell',
            '.bat': 'bat',
            '.ps1': 'powershell',
            '.vue': 'vue',
            '.txt': 'plaintext',
            '.log': 'plaintext',
            '.conf': 'apache',
            '.ini': 'ini',
            '.cfg': 'ini'
        };
        
        return languageMap[ext.toLowerCase()] || 'plaintext';
    }

    // Dosya watchers
    watchFile(filePath, callback) {
        if (!this.isPathAllowed(filePath)) {
            throw new Error('Watch access denied');
        }

        if (this.watchers.has(filePath)) {
            this.watchers.get(filePath).close();
        }

        const watcher = chokidar.watch(filePath, {
            ignored: /(^|[\/\\])\../, // ignore dotfiles
            persistent: true
        });

        watcher.on('change', () => {
            callback('changed', filePath);
        });

        watcher.on('unlink', () => {
            callback('deleted', filePath);
        });

        this.watchers.set(filePath, watcher);
        return watcher;
    }

    // Watcher temizle
    unwatchFile(filePath) {
        if (this.watchers.has(filePath)) {
            this.watchers.get(filePath).close();
            this.watchers.delete(filePath);
        }
    }

    // Tüm watchers'ı temizle
    cleanup() {
        for (const watcher of this.watchers.values()) {
            watcher.close();
        }
        this.watchers.clear();
    }
}

module.exports = FileManager;