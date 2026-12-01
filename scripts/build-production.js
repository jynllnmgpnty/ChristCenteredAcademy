import fs from 'fs';
import path from 'path';
import crypto from 'crypto';
import { fileURLToPath } from 'url';
import JavaScriptObfuscator from 'javascript-obfuscator';
import { minify as terserMinify } from 'terser';
import CleanCSS from 'clean-css';
import { minify as htmlMinify } from 'html-minifier-terser';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

const buildDir = path.join(rootDir, 'public', 'build');
const assetsDir = path.join(buildDir, 'assets');
const manifestPath = path.join(buildDir, 'manifest.json');
const distDir = path.join(rootDir, 'dist');
if (fs.existsSync(distDir)) {
    fs.rmSync(distDir, { recursive: true, force: true });
}

function getHash(content) {
    return crypto.createHash('sha256').update(content).digest('hex').substring(0, 8);
}

async function runProductionHardening() {
    console.log('\n🔒 Starting Production Obfuscation & Hardening Pipeline...\n');

    if (!fs.existsSync(manifestPath)) {
        console.error('❌ Error: manifest.json not found in public/build. Run `vite build` first.');
        process.exit(1);
    }

    const manifest = JSON.parse(fs.readFileSync(manifestPath, 'utf-8'));
    const cleanCss = new CleanCSS({ level: 2 });

    let jsObfuscatedCount = 0;
    let cssMinifiedCount = 0;

    // 1. Process and Obfuscate JavaScript files
    for (const [entryKey, entryValue] of Object.entries(manifest)) {
        const originalRelFile = entryValue.file;
        const originalFilePath = path.join(buildDir, originalRelFile);

        if (!fs.existsSync(originalFilePath)) continue;

        if (originalRelFile.endsWith('.js')) {
            console.log(`📦 Processing JS: ${originalRelFile}`);
            const originalCode = fs.readFileSync(originalFilePath, 'utf-8');

            // Step A: Terser - Drop console.log, debugger, and comments
            const terserResult = await terserMinify(originalCode, {
                compress: {
                    drop_console: true,
                    drop_debugger: true,
                    pure_funcs: ['console.log', 'console.debug', 'console.info']
                },
                format: {
                    comments: false
                },
                sourceMap: false
            });

            const minifiedCode = terserResult.code || originalCode;

            // Step B: JavaScript Obfuscator - Compact, string array, base64 encoding, hex names
            const obfuscatedResult = JavaScriptObfuscator.obfuscate(minifiedCode, {
                compact: true,
                controlFlowFlattening: false,
                deadCodeInjection: false,
                debugProtection: false,
                disableConsoleOutput: true,
                identifierNamesGenerator: 'hexadecimal',
                log: false,
                numbersToExpressions: false,
                renameGlobals: false,
                selfDefending: false,
                simplify: true,
                splitStrings: false,
                stringArray: true,
                stringArrayCallsTransform: true,
                stringArrayEncoding: ['base64'],
                stringArrayIndexShift: true,
                stringArrayRotate: true,
                stringArrayShuffle: true,
                stringArrayWrappersCount: 1,
                stringArrayWrappersChainedCalls: true,
                stringArrayThreshold: 0.8,
                transformObjectKeys: false,
                unicodeEscapeSequence: false,
                sourceMap: false
            });

            const obfuscatedCode = obfuscatedResult.getObfuscatedCode();
            const newHash = getHash(obfuscatedCode);
            const baseName = path.basename(originalRelFile).split('-')[0];
            const newFileName = `assets/${baseName}-${newHash}.js`;
            const newFilePath = path.join(buildDir, newFileName);

            // If filename changed, remove old file
            if (newFilePath !== originalFilePath && fs.existsSync(originalFilePath)) {
                fs.unlinkSync(originalFilePath);
            }

            fs.writeFileSync(newFilePath, obfuscatedCode, 'utf-8');
            manifest[entryKey].file = newFileName;
            jsObfuscatedCount++;
            console.log(`   ✓ Obfuscated & hashed -> ${newFileName} (${(obfuscatedCode.length / 1024).toFixed(2)} KB)`);
        } else if (originalRelFile.endsWith('.css')) {
            console.log(`🎨 Processing CSS: ${originalRelFile}`);
            const originalCss = fs.readFileSync(originalFilePath, 'utf-8');
            const minifiedCss = cleanCss.minify(originalCss).styles;
            const newHash = getHash(minifiedCss);
            const baseName = path.basename(originalRelFile).split('-')[0];
            const newFileName = `assets/${baseName}-${newHash}.css`;
            const newFilePath = path.join(buildDir, newFileName);

            if (newFilePath !== originalFilePath && fs.existsSync(originalFilePath)) {
                fs.unlinkSync(originalFilePath);
            }

            fs.writeFileSync(newFilePath, minifiedCss, 'utf-8');
            manifest[entryKey].file = newFileName;
            cssMinifiedCount++;
            console.log(`   ✓ Cleaned & hashed -> ${newFileName} (${(minifiedCss.length / 1024).toFixed(2)} KB)`);
        }
    }

    // Save updated manifest so Laravel @vite matches exact hashed assets
    fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2), 'utf-8');

    // 2. Front-end Secret & Credential Scanner
    console.log('\n🔍 Scanning front-end assets for credentials, API keys, or secrets...');
    const secretPatterns = [
        { name: 'Gemini API Key', pattern: /AIzaSy[A-Za-z0-9_-]{33}/ },
        { name: 'Generic API Key', pattern: /(?:api_key|apikey|secret_key|app_secret)\s*[:=]\s*['"][A-Za-z0-9_-]{16,}['"]/i },
        { name: 'Database Password', pattern: /(?:db_password|database_password)\s*[:=]\s*['"][^'"]+['"]/i },
        { name: 'AWS Secret Key', pattern: /(?:aws_secret_access_key)\s*[:=]\s*['"][A-Za-z0-9\/+=]{40}['"]/i },
        { name: 'Private Key Header', pattern: /-----BEGIN (?:RSA )?PRIVATE KEY-----/ }
    ];

    let secretsFound = 0;
    const compiledAssets = fs.existsSync(assetsDir) ? fs.readdirSync(assetsDir) : [];
    for (const f of compiledAssets) {
        const filePath = path.join(assetsDir, f);
        const content = fs.readFileSync(filePath, 'utf-8');
        for (const sp of secretPatterns) {
            if (sp.pattern.test(content)) {
                console.warn(`⚠️ WARNING: Possible ${sp.name} detected in ${f}!`);
                secretsFound++;
            }
        }
    }

    if (secretsFound === 0) {
        console.log('✅ Front-end Secret Scan PASSED: Zero API keys, passwords, or secrets found in client code.');
    } else {
        console.warn(`⚠️ Front-end Secret Scan flagged ${secretsFound} warning(s). Please review client files.`);
    }

    console.log('\n✨ Production Build & Obfuscation Complete!\n');
}

runProductionHardening().catch(err => {
    console.error('Build hardening failed:', err);
    process.exit(1);
});
