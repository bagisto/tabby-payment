import fs from "fs";
import { STATE_DIR_PATH } from "../playwright.config";

export type TestProduct = {
    name: string;
    sku: string;
    price: number;
};

export type StoreFixtures = {
    product: TestProduct;
};

const FIXTURES_PATH = `${STATE_DIR_PATH}/fixtures.json`;

export function saveFixtures(fixtures: StoreFixtures): void {
    fs.mkdirSync(STATE_DIR_PATH, { recursive: true });

    fs.writeFileSync(FIXTURES_PATH, JSON.stringify(fixtures, null, 4));
}

export function readFixtures(): StoreFixtures {
    if (!fs.existsSync(FIXTURES_PATH)) {
        throw new Error(
            "Store fixtures are missing. The setup project did not complete.",
        );
    }

    return JSON.parse(fs.readFileSync(FIXTURES_PATH, "utf-8"));
}

export function testProduct(): TestProduct {
    return readFixtures().product;
}
