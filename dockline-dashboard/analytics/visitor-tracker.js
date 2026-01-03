const mongoose = require('mongoose');
const geoip = require('geoip-lite');
const UAParser = require('ua-parser-js');

// Visitor Schema
const visitorSchema = new mongoose.Schema({
    sessionId: { type: String, required: true, unique: true },
    ipAddress: { type: String, required: true },
    userAgent: String,
    timestamp: { type: Date, default: Date.now },
    lastActivity: { type: Date, default: Date.now },
    
    // Geographic data
    country: String,
    region: String,
    city: String,
    timezone: String,
    coordinates: {
        lat: Number,
        lon: Number
    },
    
    // Device & Browser info
    browser: {
        name: String,
        version: String
    },
    os: {
        name: String,
        version: String
    },
    device: {
        type: String,
        vendor: String,
        model: String
    },
    
    // Page tracking
    pages: [{
        url: String,
        title: String,
        timestamp: Date,
        loadTime: Number,
        timeOnPage: Number
    }],
    
    // Interaction data
    interactions: [{
        type: String, // click, scroll, focus, blur
        element: String,
        timestamp: Date,
        data: mongoose.Schema.Types.Mixed
    }],
    
    // Session data
    referrer: String,
    entryPage: String,
    exitPage: String,
    sessionDuration: Number,
    pageViews: { type: Number, default: 0 },
    isBot: { type: Boolean, default: false },
    isActive: { type: Boolean, default: true }
});

// Page Analytics Schema
const pageAnalyticsSchema = new mongoose.Schema({
    url: { type: String, required: true },
    title: String,
    date: { type: Date, default: Date.now },
    
    // Performance metrics
    performance: {
        loadTime: Number,
        domReady: Number,
        firstPaint: Number,
        firstContentfulPaint: Number,
        largestContentfulPaint: Number
    },
    
    // Engagement metrics
    engagement: {
        averageTimeOnPage: Number,
        bounceRate: Number,
        exitRate: Number,
        scrollDepth: {
            avg: Number,
            distribution: {
                '25': Number,
                '50': Number,
                '75': Number,
                '100': Number
            }
        }
    },
    
    // Traffic data
    traffic: {
        uniqueVisitors: Number,
        pageViews: Number,
        newVisitors: Number,
        returningVisitors: Number
    },
    
    // Device breakdown
    devices: {
        desktop: Number,
        mobile: Number,
        tablet: Number
    },
    
    // Browser breakdown
    browsers: mongoose.Schema.Types.Mixed,
    
    // Geographic breakdown
    countries: mongoose.Schema.Types.Mixed,
    
    // Referrer data
    referrers: mongoose.Schema.Types.Mixed
});

const Visitor = mongoose.model('Visitor', visitorSchema);
const PageAnalytics = mongoose.model('PageAnalytics', pageAnalyticsSchema);

class VisitorTracker {
    constructor() {
        this.activeVisitors = new Map();
        this.realTimeData = {
            currentVisitors: 0,
            todayVisitors: 0,
            pageViews: 0,
            avgSessionDuration: 0,
            topPages: [],
            topCountries: [],
            topBrowsers: [],
            trafficSources: []
        };
        
        // Update real-time data every 30 seconds
        setInterval(() => this.updateRealTimeData(), 30000);
        
        // Clean inactive visitors every 5 minutes
        setInterval(() => this.cleanInactiveVisitors(), 300000);
    }
    
    // Track new visitor or update existing
    async trackVisitor(req, additionalData = {}) {
        try {
            const ip = this.getClientIP(req);
            const userAgent = req.get('User-Agent') || '';
            const sessionId = this.generateSessionId(ip, userAgent);
            
            // Get geographic data
            const geo = geoip.lookup(ip) || {};
            
            // Parse user agent
            const parser = new UAParser(userAgent);
            const uaResult = parser.getResult();
            
            // Check if bot
            const isBot = this.detectBot(userAgent);
            
            let visitor = await Visitor.findOne({ sessionId });
            
            if (!visitor) {
                // New visitor
                visitor = new Visitor({
                    sessionId,
                    ipAddress: ip,
                    userAgent,
                    country: geo.country || 'Unknown',
                    region: geo.region || 'Unknown',
                    city: geo.city || 'Unknown',
                    timezone: geo.timezone || 'Unknown',
                    coordinates: geo.ll ? { lat: geo.ll[0], lon: geo.ll[1] } : null,
                    browser: {
                        name: uaResult.browser.name || 'Unknown',
                        version: uaResult.browser.version || 'Unknown'
                    },
                    os: {
                        name: uaResult.os.name || 'Unknown',
                        version: uaResult.os.version || 'Unknown'
                    },
                    device: {
                        type: uaResult.device.type || 'desktop',
                        vendor: uaResult.device.vendor || 'Unknown',
                        model: uaResult.device.model || 'Unknown'
                    },
                    referrer: req.get('Referer') || 'Direct',
                    entryPage: req.originalUrl || '/',
                    isBot,
                    ...additionalData
                });
                
                await visitor.save();
                this.activeVisitors.set(sessionId, visitor);
            } else {
                // Update existing visitor
                visitor.lastActivity = new Date();
                visitor.isActive = true;
                await visitor.save();
                this.activeVisitors.set(sessionId, visitor);
            }
            
            return visitor;
        } catch (error) {
            console.error('Error tracking visitor:', error);
            return null;
        }
    }
    
    // Track page view
    async trackPageView(sessionId, pageData) {
        try {
            const visitor = await Visitor.findOne({ sessionId });
            if (!visitor) return null;
            
            const pageView = {
                url: pageData.url,
                title: pageData.title,
                timestamp: new Date(),
                loadTime: pageData.loadTime || 0
            };
            
            visitor.pages.push(pageView);
            visitor.pageViews += 1;
            visitor.lastActivity = new Date();
            
            await visitor.save();
            
            // Update page analytics
            await this.updatePageAnalytics(pageData);
            
            return pageView;
        } catch (error) {
            console.error('Error tracking page view:', error);
            return null;
        }
    }
    
    // Track user interaction
    async trackInteraction(sessionId, interaction) {
        try {
            const visitor = await Visitor.findOne({ sessionId });
            if (!visitor) return null;
            
            visitor.interactions.push({
                type: interaction.type,
                element: interaction.element,
                timestamp: new Date(),
                data: interaction.data
            });
            
            visitor.lastActivity = new Date();
            await visitor.save();
            
            return true;
        } catch (error) {
            console.error('Error tracking interaction:', error);
            return false;
        }
    }
    
    // Get real-time analytics data
    async getRealTimeData() {
        try {
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            
            // Current active visitors (active in last 5 minutes)
            const fiveMinutesAgo = new Date(now - 5 * 60 * 1000);
            const currentVisitors = await Visitor.countDocuments({
                lastActivity: { $gte: fiveMinutesAgo },
                isBot: false
            });
            
            // Today's visitors
            const todayVisitors = await Visitor.countDocuments({
                timestamp: { $gte: today },
                isBot: false
            });
            
            // Today's page views
            const pageViewsResult = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false } },
                { $group: { _id: null, totalPageViews: { $sum: '$pageViews' } } }
            ]);
            const pageViews = pageViewsResult[0]?.totalPageViews || 0;
            
            // Average session duration
            const avgDurationResult = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false, sessionDuration: { $gt: 0 } } },
                { $group: { _id: null, avgDuration: { $avg: '$sessionDuration' } } }
            ]);
            const avgSessionDuration = Math.round(avgDurationResult[0]?.avgDuration || 0);
            
            // Top pages today
            const topPages = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false } },
                { $unwind: '$pages' },
                { $match: { 'pages.timestamp': { $gte: today } } },
                { $group: { _id: '$pages.url', views: { $sum: 1 }, title: { $first: '$pages.title' } } },
                { $sort: { views: -1 } },
                { $limit: 5 }
            ]);
            
            // Top countries today
            const topCountries = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false } },
                { $group: { _id: '$country', visitors: { $sum: 1 } } },
                { $sort: { visitors: -1 } },
                { $limit: 5 }
            ]);
            
            // Top browsers today
            const topBrowsers = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false } },
                { $group: { _id: '$browser.name', visitors: { $sum: 1 } } },
                { $sort: { visitors: -1 } },
                { $limit: 5 }
            ]);
            
            // Traffic sources
            const trafficSources = await Visitor.aggregate([
                { $match: { timestamp: { $gte: today }, isBot: false } },
                { $group: { 
                    _id: { 
                        $cond: [
                            { $eq: ['$referrer', 'Direct'] },
                            'Direct',
                            { $cond: [
                                { $regexMatch: { input: '$referrer', regex: /google/i } },
                                'Google',
                                { $cond: [
                                    { $regexMatch: { input: '$referrer', regex: /facebook|fb/i } },
                                    'Facebook',
                                    'Other'
                                ]}
                            ]}
                        ]
                    },
                    visitors: { $sum: 1 }
                }},
                { $sort: { visitors: -1 } }
            ]);
            
            this.realTimeData = {
                currentVisitors,
                todayVisitors,
                pageViews,
                avgSessionDuration,
                topPages: topPages.map(p => ({
                    url: p._id,
                    title: p.title || p._id,
                    views: p.views
                })),
                topCountries: topCountries.map(c => ({
                    country: c._id,
                    visitors: c.visitors
                })),
                topBrowsers: topBrowsers.map(b => ({
                    browser: b._id,
                    visitors: b.visitors
                })),
                trafficSources: trafficSources.map(s => ({
                    source: s._id,
                    visitors: s.visitors
                }))
            };
            
            return this.realTimeData;
        } catch (error) {
            console.error('Error getting real-time data:', error);
            return this.realTimeData;
        }
    }
    
    // Get historical analytics
    async getHistoricalData(days = 7) {
        try {
            const endDate = new Date();
            const startDate = new Date(endDate - days * 24 * 60 * 60 * 1000);
            
            // Daily visitors
            const dailyVisitors = await Visitor.aggregate([
                { $match: { timestamp: { $gte: startDate }, isBot: false } },
                { $group: {
                    _id: { $dateToString: { format: '%Y-%m-%d', date: '$timestamp' } },
                    visitors: { $sum: 1 },
                    pageViews: { $sum: '$pageViews' }
                }},
                { $sort: { '_id': 1 } }
            ]);
            
            // Hourly visitors (last 24 hours)
            const hourlyVisitors = await Visitor.aggregate([
                { $match: { 
                    timestamp: { $gte: new Date(endDate - 24 * 60 * 60 * 1000) },
                    isBot: false 
                }},
                { $group: {
                    _id: { $dateToString: { format: '%H', date: '$timestamp' } },
                    visitors: { $sum: 1 }
                }},
                { $sort: { '_id': 1 } }
            ]);
            
            return {
                dailyVisitors,
                hourlyVisitors
            };
        } catch (error) {
            console.error('Error getting historical data:', error);
            return { dailyVisitors: [], hourlyVisitors: [] };
        }
    }
    
    // Helper methods
    getClientIP(req) {
        return req.ip || 
               req.connection.remoteAddress ||
               req.socket.remoteAddress ||
               (req.connection.socket ? req.connection.socket.remoteAddress : null) ||
               '127.0.0.1';
    }
    
    generateSessionId(ip, userAgent) {
        const crypto = require('crypto');
        return crypto.createHash('sha256')
                    .update(ip + userAgent + Math.floor(Date.now() / (1000 * 60 * 30))) // 30-minute sessions
                    .digest('hex');
    }
    
    detectBot(userAgent) {
        const botPatterns = [
            /bot/i, /spider/i, /crawl/i, /slurp/i, /facebook/i,
            /twitter/i, /linkedinbot/i, /whatsapp/i, /telegram/i,
            /googlebot/i, /bingbot/i, /yandex/i, /baiduspider/i
        ];
        
        return botPatterns.some(pattern => pattern.test(userAgent));
    }
    
    async updateRealTimeData() {
        await this.getRealTimeData();
    }
    
    async cleanInactiveVisitors() {
        const thirtyMinutesAgo = new Date(Date.now() - 30 * 60 * 1000);
        
        try {
            // Mark visitors as inactive
            await Visitor.updateMany(
                { lastActivity: { $lt: thirtyMinutesAgo }, isActive: true },
                { $set: { isActive: false, exitPage: { $arrayElemAt: ['$pages.url', -1] } } }
            );
            
            // Calculate session durations
            const inactiveVisitors = await Visitor.find({
                lastActivity: { $lt: thirtyMinutesAgo },
                isActive: false,
                sessionDuration: { $exists: false }
            });
            
            for (const visitor of inactiveVisitors) {
                const sessionDuration = visitor.lastActivity - visitor.timestamp;
                await Visitor.updateOne(
                    { _id: visitor._id },
                    { $set: { sessionDuration: Math.max(0, sessionDuration / 1000) } }
                );
            }
            
            // Remove from active visitors map
            for (const [sessionId, visitor] of this.activeVisitors.entries()) {
                if (visitor.lastActivity < thirtyMinutesAgo) {
                    this.activeVisitors.delete(sessionId);
                }
            }
        } catch (error) {
            console.error('Error cleaning inactive visitors:', error);
        }
    }
    
    async updatePageAnalytics(pageData) {
        // This would update page-specific analytics
        // Implementation depends on specific requirements
    }
}

module.exports = VisitorTracker;