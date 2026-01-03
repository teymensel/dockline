class FileManagerApp {
    constructor() {
        this.editor = null;
        this.openFiles = new Map();
        this.activeFile = null;
        this.fileTree = null;
        this.searchResults = [];
        this.contextTarget = null;
        
        // File icons mapping
        this.fileIcons = {
            'js': 'fab fa-js-square',
            'html': 'fab fa-html5',
            'css': 'fab fa-css3-alt',
            'php': 'fab fa-php',
            'py': 'fab fa-python',
            'java': 'fab fa-java',
            'json': 'fas fa-code',
            'xml': 'fas fa-code',
            'md': 'fab fa-markdown',
            'txt': 'fas fa-file-alt',
            'sql': 'fas fa-database',
            'sh': 'fas fa-terminal',
            'bat': 'fas fa-terminal',
            'log': 'fas fa-file-alt',
            'conf': 'fas fa-cog',
            'ini': 'fas fa-cog',
            'yml': 'fas fa-code',
            'yaml': 'fas fa-code'
        };
    }

    async init() {
        await this.initEditor();
        this.bindEvents();
        this.loadFileTree();
        
        // Auto-save on Ctrl+S
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                this.saveActiveFile();
            }
        });
        
        // Hide context menu on click outside
        document.addEventListener('click', () => {
            this.hideContextMenu();
        });
        
        console.log('File Manager initialized');
    }

    async initEditor() {
        this.editor = monaco.editor.create(document.getElementById('monaco-editor'), {
            value: '// Welcome to File Manager\n// Select a file from the tree to start editing',
            language: 'javascript',
            theme: 'vs-dark',
            fontSize: 14,
            lineNumbers: 'on',
            minimap: { enabled: true },
            scrollBeyondLastLine: false,
            automaticLayout: true,
            wordWrap: 'on',
            bracketPairColorization: { enabled: true },
            guides: {
                bracketPairs: true,
                indentation: true
            },
            suggest: {
                showIcons: true,
                showSnippets: true
            },
            quickSuggestions: {
                other: true,
                comments: true,
                strings: true
            }
        });

        // Editor events
        this.editor.onDidChangeModelContent(() => {
            if (this.activeFile) {
                const content = this.editor.getValue();
                this.openFiles.get(this.activeFile).modified = true;
                this.openFiles.get(this.activeFile).content = content;
                this.updateFileTab(this.activeFile);
                this.updateSaveButton();
            }
        });

        this.editor.onDidChangeCursorPosition((e) => {
            const position = e.position;
            document.getElementById('cursorPosition').textContent = 
                `Ln ${position.lineNumber}, Col ${position.column}`;
        });

        console.log('Monaco Editor initialized');
    }

    bindEvents() {
        // Toolbar buttons
        document.getElementById('newFileBtn').addEventListener('click', () => {
            this.showNewFileDialog();
        });

        document.getElementById('newFolderBtn').addEventListener('click', () => {
            this.showNewFolderDialog();
        });

        document.getElementById('refreshBtn').addEventListener('click', () => {
            this.loadFileTree();
        });

        // Action buttons
        document.getElementById('saveBtn').addEventListener('click', () => {
            this.saveActiveFile();
        });

        document.getElementById('saveAsBtn').addEventListener('click', () => {
            this.showSaveAsDialog();
        });

        document.getElementById('closeBtn').addEventListener('click', () => {
            this.closeActiveFile();
        });

        // Search
        document.getElementById('searchBtn').addEventListener('click', () => {
            this.toggleSearchPanel();
        });

        document.getElementById('searchForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.performSearch();
        });

        // Hide search panel when clicking outside
        document.addEventListener('click', (e) => {
            const searchPanel = document.getElementById('searchPanel');
            const searchBtn = document.getElementById('searchBtn');
            
            if (!searchPanel.contains(e.target) && e.target !== searchBtn) {
                searchPanel.style.display = 'none';
            }
        });
    }

    async loadFileTree() {
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/tree');
            const data = await response.json();
            
            if (data.success) {
                this.fileTree = data.data;
                this.renderFileTree();
                this.showNotification('File tree loaded successfully', 'success');
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error loading file tree:', error);
            this.showNotification('Error loading file tree: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    renderFileTree() {
        const treeContainer = document.getElementById('fileTree');
        treeContainer.innerHTML = '';
        
        if (this.fileTree) {
            const treeElement = this.createTreeItem(this.fileTree, true);
            treeContainer.appendChild(treeElement);
        }
    }

    createTreeItem(item, isRoot = false) {
        const div = document.createElement('div');
        
        // Main item
        const itemDiv = document.createElement('div');
        itemDiv.className = `tree-item ${item.type}`;
        itemDiv.dataset.path = item.path;
        
        // Icon
        const icon = document.createElement('i');
        if (item.type === 'directory') {
            icon.className = 'fas fa-folder icon';
        } else {
            const ext = item.extension ? item.extension.substring(1) : '';
            icon.className = this.fileIcons[ext] || 'fas fa-file icon';
        }
        
        // Name
        const name = document.createElement('span');
        name.className = 'name';
        name.textContent = item.name;
        
        itemDiv.appendChild(icon);
        itemDiv.appendChild(name);
        
        // Size for files
        if (item.type === 'file' && item.size) {
            const size = document.createElement('span');
            size.className = 'size';
            size.textContent = this.formatFileSize(item.size);
            itemDiv.appendChild(size);
        }
        
        // Click events
        itemDiv.addEventListener('click', (e) => {
            e.stopPropagation();
            if (item.type === 'file') {
                this.openFile(item.path);
            } else {
                this.toggleDirectory(itemDiv);
            }
        });
        
        // Context menu
        itemDiv.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            this.showContextMenu(e, item);
        });
        
        div.appendChild(itemDiv);
        
        // Children for directories
        if (item.type === 'directory' && item.children && item.children.length > 0) {
            const children = document.createElement('div');
            children.className = 'tree-children';
            children.style.display = isRoot ? 'block' : 'none';
            
            item.children
                .sort((a, b) => {
                    if (a.type !== b.type) {
                        return a.type === 'directory' ? -1 : 1;
                    }
                    return a.name.localeCompare(b.name);
                })
                .forEach(child => {
                    children.appendChild(this.createTreeItem(child));
                });
            
            div.appendChild(children);
        }
        
        return div;
    }

    toggleDirectory(itemDiv) {
        const children = itemDiv.parentElement.querySelector('.tree-children');
        if (children) {
            const isVisible = children.style.display !== 'none';
            children.style.display = isVisible ? 'none' : 'block';
            
            const icon = itemDiv.querySelector('.icon');
            icon.className = isVisible ? 'fas fa-folder icon' : 'fas fa-folder-open icon';
        }
    }

    async openFile(filePath) {
        if (this.openFiles.has(filePath)) {
            this.switchToFile(filePath);
            return;
        }

        this.showLoading();
        
        try {
            const response = await fetch(`/api/files/read?path=${encodeURIComponent(filePath)}`);
            const data = await response.json();
            
            if (data.success) {
                const fileData = data.data;
                this.openFiles.set(filePath, {
                    ...fileData,
                    modified: false
                });
                
                this.switchToFile(filePath);
                this.createFileTab(filePath);
                this.showNotification('File opened successfully', 'success');
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error opening file:', error);
            this.showNotification('Error opening file: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    switchToFile(filePath) {
        const fileData = this.openFiles.get(filePath);
        if (!fileData) return;
        
        this.activeFile = filePath;
        
        // Update editor
        const model = monaco.editor.createModel(fileData.content, fileData.language);
        this.editor.setModel(model);
        
        // Update UI
        this.updateActiveTab();
        this.updateFileInfo(fileData);
        this.updateSaveButton();
        
        // Update status
        document.getElementById('fileLanguage').textContent = fileData.language;
    }

    createFileTab(filePath) {
        const fileData = this.openFiles.get(filePath);
        const tabsContainer = document.getElementById('fileTabs');
        
        const tab = document.createElement('div');
        tab.className = 'file-tab';
        tab.dataset.path = filePath;
        
        // Icon
        const icon = document.createElement('i');
        const ext = fileData.extension ? fileData.extension.substring(1) : '';
        icon.className = this.fileIcons[ext] || 'fas fa-file';
        
        // Name
        const name = document.createElement('span');
        name.textContent = fileData.name;
        
        // Close button
        const closeBtn = document.createElement('span');
        closeBtn.className = 'close-btn';
        closeBtn.innerHTML = '&times;';
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.closeFile(filePath);
        });
        
        tab.appendChild(icon);
        tab.appendChild(name);
        tab.appendChild(closeBtn);
        
        tab.addEventListener('click', () => {
            this.switchToFile(filePath);
        });
        
        tabsContainer.appendChild(tab);
    }

    updateFileTab(filePath) {
        const tab = document.querySelector(`[data-path="${CSS.escape(filePath)}"]`);
        if (tab) {
            const fileData = this.openFiles.get(filePath);
            const name = tab.querySelector('span:not(.close-btn)');
            name.textContent = fileData.name + (fileData.modified ? ' •' : '');
        }
    }

    updateActiveTab() {
        document.querySelectorAll('.file-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        
        if (this.activeFile) {
            const activeTab = document.querySelector(`[data-path="${CSS.escape(this.activeFile)}"]`);
            if (activeTab) {
                activeTab.classList.add('active');
            }
        }
    }

    updateFileInfo(fileData) {
        const fileInfo = document.getElementById('fileInfo');
        const sizeText = this.formatFileSize(fileData.size);
        const modifiedText = new Date(fileData.modified).toLocaleString();
        fileInfo.textContent = `${fileData.name} • ${sizeText} • Modified: ${modifiedText}`;
    }

    updateSaveButton() {
        const saveBtn = document.getElementById('saveBtn');
        const saveAsBtn = document.getElementById('saveAsBtn');
        const closeBtn = document.getElementById('closeBtn');
        
        if (this.activeFile) {
            const fileData = this.openFiles.get(this.activeFile);
            saveBtn.disabled = !fileData.modified;
            saveAsBtn.disabled = false;
            closeBtn.disabled = false;
        } else {
            saveBtn.disabled = true;
            saveAsBtn.disabled = true;
            closeBtn.disabled = true;
        }
    }

    async saveActiveFile() {
        if (!this.activeFile) return;
        
        const fileData = this.openFiles.get(this.activeFile);
        if (!fileData.modified) return;
        
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/write', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    path: this.activeFile,
                    content: fileData.content
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                fileData.modified = false;
                fileData.size = data.data.size;
                fileData.modified = data.data.modified;
                
                this.updateFileTab(this.activeFile);
                this.updateFileInfo(fileData);
                this.updateSaveButton();
                
                this.showNotification('File saved successfully', 'success');
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error saving file:', error);
            this.showNotification('Error saving file: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    closeFile(filePath) {
        const fileData = this.openFiles.get(filePath);
        
        if (fileData && fileData.modified) {
            const confirmed = confirm('File has unsaved changes. Are you sure you want to close it?');
            if (!confirmed) return;
        }
        
        this.openFiles.delete(filePath);
        
        // Remove tab
        const tab = document.querySelector(`[data-path="${CSS.escape(filePath)}"]`);
        if (tab) {
            tab.remove();
        }
        
        // Switch to another file or clear editor
        if (this.activeFile === filePath) {
            const remainingFiles = Array.from(this.openFiles.keys());
            if (remainingFiles.length > 0) {
                this.switchToFile(remainingFiles[0]);
            } else {
                this.activeFile = null;
                this.editor.setValue('// No file open\n// Select a file from the tree to start editing');
                this.editor.updateOptions({ readOnly: true });
                document.getElementById('fileInfo').textContent = 'Ready';
                document.getElementById('fileLanguage').textContent = 'plaintext';
                this.updateSaveButton();
            }
        }
    }

    closeActiveFile() {
        if (this.activeFile) {
            this.closeFile(this.activeFile);
        }
    }

    showNewFileDialog() {
        const fileName = prompt('Enter file name:');
        if (fileName) {
            this.createNewFile(fileName);
        }
    }

    async createNewFile(fileName) {
        const currentPath = this.getCurrentDirectory();
        
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    dirPath: currentPath,
                    fileName: fileName,
                    content: ''
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadFileTree();
                this.showNotification('File created successfully', 'success');
                
                // Open the new file
                setTimeout(() => {
                    this.openFile(data.data.path);
                }, 500);
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error creating file:', error);
            this.showNotification('Error creating file: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    showNewFolderDialog() {
        const folderName = prompt('Enter folder name:');
        if (folderName) {
            this.createNewFolder(folderName);
        }
    }

    async createNewFolder(folderName) {
        const currentPath = this.getCurrentDirectory();
        
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/create-directory', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    dirPath: currentPath,
                    folderName: folderName
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadFileTree();
                this.showNotification('Folder created successfully', 'success');
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error creating folder:', error);
            this.showNotification('Error creating folder: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    getCurrentDirectory() {
        // Return htdocs as default directory
        return require('path').join(process.cwd(), '..', 'htdocs');
    }

    toggleSearchPanel() {
        const panel = document.getElementById('searchPanel');
        panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
        
        if (panel.style.display === 'block') {
            document.getElementById('searchQuery').focus();
        }
    }

    async performSearch() {
        const query = document.getElementById('searchQuery').value.trim();
        if (!query) return;
        
        const rootPath = document.getElementById('searchPath').value;
        const options = {
            caseSensitive: document.getElementById('caseSensitive').checked,
            wholeWord: document.getElementById('wholeWord').checked,
            regex: document.getElementById('useRegex').checked,
            includeContent: document.getElementById('includeContent').checked
        };
        
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/search', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    rootPath: rootPath,
                    query: query,
                    options: options
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.searchResults = data.data;
                this.renderSearchResults();
                this.showNotification(`Found ${this.searchResults.length} results`, 'success');
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error searching:', error);
            this.showNotification('Error searching: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    renderSearchResults() {
        const container = document.getElementById('searchResults');
        container.innerHTML = '';
        
        if (this.searchResults.length === 0) {
            container.innerHTML = '<div style="text-align: center; padding: 20px; color: #666;">No results found</div>';
            return;
        }
        
        this.searchResults.forEach(result => {
            const resultDiv = document.createElement('div');
            resultDiv.className = 'search-result';
            
            const fileDiv = document.createElement('div');
            fileDiv.className = 'result-file';
            fileDiv.textContent = result.name;
            
            const lineDiv = document.createElement('div');
            lineDiv.className = 'result-line';
            lineDiv.textContent = result.type === 'content' ? `Line ${result.line}` : 'Filename match';
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'result-content';
            contentDiv.textContent = result.match;
            
            resultDiv.appendChild(fileDiv);
            resultDiv.appendChild(lineDiv);
            resultDiv.appendChild(contentDiv);
            
            resultDiv.addEventListener('click', () => {
                this.openFile(result.path);
                if (result.line > 0) {
                    setTimeout(() => {
                        this.editor.revealLineInCenter(result.line);
                        this.editor.setPosition({ lineNumber: result.line, column: 1 });
                    }, 100);
                }
            });
            
            container.appendChild(resultDiv);
        });
    }

    showContextMenu(event, item) {
        const contextMenu = document.getElementById('contextMenu');
        this.contextTarget = item;
        
        contextMenu.style.left = event.pageX + 'px';
        contextMenu.style.top = event.pageY + 'px';
        contextMenu.style.display = 'block';
        
        // Bind context menu actions
        contextMenu.querySelectorAll('.context-item').forEach(menuItem => {
            menuItem.onclick = (e) => {
                e.stopPropagation();
                this.handleContextAction(menuItem.dataset.action, item);
                this.hideContextMenu();
            };
        });
    }

    hideContextMenu() {
        document.getElementById('contextMenu').style.display = 'none';
        this.contextTarget = null;
    }

    async handleContextAction(action, item) {
        switch (action) {
            case 'open':
                if (item.type === 'file') {
                    this.openFile(item.path);
                }
                break;
                
            case 'rename':
                const newName = prompt('Enter new name:', item.name);
                if (newName && newName !== item.name) {
                    await this.renameItem(item.path, newName);
                }
                break;
                
            case 'copy':
                navigator.clipboard.writeText(item.path);
                this.showNotification('Path copied to clipboard', 'success');
                break;
                
            case 'delete':
                const confirmed = confirm(`Are you sure you want to delete "${item.name}"?`);
                if (confirmed) {
                    await this.deleteItem(item.path);
                }
                break;
        }
    }

    async renameItem(oldPath, newName) {
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/rename', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    oldPath: oldPath,
                    newName: newName
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadFileTree();
                this.showNotification('Item renamed successfully', 'success');
                
                // Update open file if it was renamed
                if (this.openFiles.has(oldPath)) {
                    const fileData = this.openFiles.get(oldPath);
                    this.openFiles.delete(oldPath);
                    fileData.path = data.data.newPath;
                    fileData.name = newName;
                    this.openFiles.set(data.data.newPath, fileData);
                    
                    if (this.activeFile === oldPath) {
                        this.activeFile = data.data.newPath;
                    }
                }
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error renaming item:', error);
            this.showNotification('Error renaming item: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    async deleteItem(itemPath) {
        this.showLoading();
        
        try {
            const response = await fetch('/api/files/delete', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    path: itemPath
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.loadFileTree();
                this.showNotification('Item deleted successfully', 'success');
                
                // Close file if it was open
                if (this.openFiles.has(itemPath)) {
                    this.closeFile(itemPath);
                }
            } else {
                throw new Error(data.error);
            }
        } catch (error) {
            console.error('Error deleting item:', error);
            this.showNotification('Error deleting item: ' + error.message, 'error');
        } finally {
            this.hideLoading();
        }
    }

    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    showLoading() {
        document.getElementById('loadingOverlay').style.display = 'flex';
    }

    hideLoading() {
        document.getElementById('loadingOverlay').style.display = 'none';
    }

    showNotification(message, type = 'success') {
        const notification = document.getElementById('notification');
        notification.textContent = message;
        notification.className = `notification ${type}`;
        notification.style.display = 'block';
        
        setTimeout(() => {
            notification.style.display = 'none';
        }, 3000);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Will be initialized by Monaco Editor loader
});