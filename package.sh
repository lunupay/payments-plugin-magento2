#!/bin/bash

###############################################################################
# Lunu Payment Gateway for Magento 2 - Package Creation Script
# Version: 2.0.1
# Author: Lunu Solutions GmbH
###############################################################################

set -e

VERSION="2.0.1"
PACKAGE_NAME="lunu-magento2-plugin-v${VERSION}"
DATE=$(date +%Y%m%d)

echo "=========================================="
echo "Lunu Payment Gateway Package Creator"
echo "Version: ${VERSION}"
echo "=========================================="
echo ""

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Function to print colored output
print_success() {
    echo -e "${GREEN}✓${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}⚠${NC} $1"
}

print_error() {
    echo -e "${RED}✗${NC} $1"
}

# Check if we're in the right directory
if [ ! -d "app/code/Lunu/Merchant" ]; then
    print_error "Error: Not in the correct directory!"
    print_error "Please run this script from the project root."
    exit 1
fi

print_success "Directory check passed"

# Create package directory
PACKAGE_DIR="package/${PACKAGE_NAME}"
mkdir -p "${PACKAGE_DIR}"
print_success "Created package directory: ${PACKAGE_DIR}"

# Copy documentation files
echo ""
echo "Copying documentation files..."
cp README.md "${PACKAGE_DIR}/"
cp LICENSE "${PACKAGE_DIR}/"
cp CHANGELOG.md "${PACKAGE_DIR}/"
cp SECURITY.md "${PACKAGE_DIR}/"
cp TESTING.md "${PACKAGE_DIR}/"
cp DEPLOYMENT.md "${PACKAGE_DIR}/"
cp DEPLOYMENT_WINDOWS.md "${PACKAGE_DIR}/"
cp QUICK_START.md "${PACKAGE_DIR}/"
cp deploy-windows.bat "${PACKAGE_DIR}/"
print_success "Documentation files copied"

# Copy module files
echo ""
echo "Copying module files..."
mkdir -p "${PACKAGE_DIR}/app/code/Lunu"
cp -r app/code/Lunu/Merchant "${PACKAGE_DIR}/app/code/Lunu/"
print_success "Module files copied"

# Remove unwanted files from package
echo ""
echo "Cleaning package..."
find "${PACKAGE_DIR}" -name ".DS_Store" -delete
find "${PACKAGE_DIR}" -name "*.swp" -delete
find "${PACKAGE_DIR}" -name "*~" -delete
find "${PACKAGE_DIR}" -name ".git*" -delete
print_success "Package cleaned"

# Create ZIP archive
echo ""
echo "Creating ZIP archive..."
cd package
ZIP_NAME="${PACKAGE_NAME}.zip"
zip -r "${ZIP_NAME}" "${PACKAGE_NAME}" -q
cd ..
print_success "ZIP archive created: package/${ZIP_NAME}"

# Create TAR.GZ archive (alternative format)
echo ""
echo "Creating TAR.GZ archive..."
cd package
TAR_NAME="${PACKAGE_NAME}.tar.gz"
tar -czf "${TAR_NAME}" "${PACKAGE_NAME}"
cd ..
print_success "TAR.GZ archive created: package/${TAR_NAME}"

# Calculate checksums
echo ""
echo "Generating checksums..."
cd package
sha256sum "${ZIP_NAME}" > "${ZIP_NAME}.sha256"
sha256sum "${TAR_NAME}" > "${TAR_NAME}.sha256"
cd ..
print_success "Checksums generated"

# Display package information
echo ""
echo "=========================================="
echo "Package Information"
echo "=========================================="
echo "Package Name: ${PACKAGE_NAME}"
echo "Version: ${VERSION}"
echo "Date: ${DATE}"
echo ""
echo "Files created:"
echo "  - package/${ZIP_NAME}"
echo "  - package/${TAR_NAME}"
echo "  - package/${ZIP_NAME}.sha256"
echo "  - package/${TAR_NAME}.sha256"
echo ""

# Display file sizes
ZIP_SIZE=$(du -h "package/${ZIP_NAME}" | cut -f1)
TAR_SIZE=$(du -h "package/${TAR_NAME}" | cut -f1)
echo "Package sizes:"
echo "  - ZIP: ${ZIP_SIZE}"
echo "  - TAR.GZ: ${TAR_SIZE}"
echo ""

# Display checksums
echo "SHA256 Checksums:"
cat "package/${ZIP_NAME}.sha256"
cat "package/${TAR_NAME}.sha256"
echo ""

# Verification
echo "=========================================="
echo "Package Verification"
echo "=========================================="

# Check if all required files are present
REQUIRED_FILES=(
    "README.md"
    "LICENSE"
    "CHANGELOG.md"
    "SECURITY.md"
    "TESTING.md"
    "DEPLOYMENT.md"
    "DEPLOYMENT_WINDOWS.md"
    "QUICK_START.md"
    "deploy-windows.bat"
    "app/code/Lunu/Merchant/composer.json"
    "app/code/Lunu/Merchant/registration.php"
)

ALL_PRESENT=true
for file in "${REQUIRED_FILES[@]}"; do
    if [ -f "${PACKAGE_DIR}/${file}" ]; then
        print_success "Found: ${file}"
    else
        print_error "Missing: ${file}"
        ALL_PRESENT=false
    fi
done

echo ""
if [ "$ALL_PRESENT" = true ]; then
    print_success "All required files present"
    echo ""
    echo "=========================================="
    echo -e "${GREEN}Package creation successful!${NC}"
    echo "=========================================="
    echo ""
    echo "Next steps:"
    echo "1. Test installation: unzip package/${ZIP_NAME} and install"
    echo "2. Review PUBLICATION_CHECKLIST.md"
    echo "3. Submit to Magento Marketplace"
    echo ""
else
    print_error "Some required files are missing!"
    exit 1
fi

# Cleanup option
echo ""
read -p "Remove temporary package directory? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    rm -rf "package/${PACKAGE_NAME}"
    print_success "Temporary directory removed"
fi

echo ""
print_success "Done!"

