import { lazy } from "react";

// Every module, from its own module.json: its page, its place in the menu and
// its permissions ("users.view"). Laravel reads the same files, so after adding
// a module or a permission run: php artisan modules:sync
const manifests = import.meta.glob("../modules/*/module.json", { eager: true, import: "default" });
const pages = import.meta.glob(["../modules/*/pages/*.jsx", "!../modules/auth/**"]);

export const modules = Object.entries(manifests)
    .map(([file, module]) => ({
        ...module,
        viewPermission: `${module.key}.view`,
        // Loaded when first opened, so the login page does not download it.
        Page: lazy(pages[file.replace("module.json", `pages/${module.page}.jsx`)]),
    }))
    .sort((a, b) => a.menu.order - b.menu.order);
