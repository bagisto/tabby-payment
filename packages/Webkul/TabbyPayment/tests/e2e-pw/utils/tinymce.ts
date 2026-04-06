import { expect, type Page } from "@playwright/test";

export async function fillInTinymce(
    page: Page,
    iframeSelector: string,
    content: string
) {
    await page.waitForSelector(iframeSelector);
    const iframe = page.frameLocator(iframeSelector);
    const editorBody = iframe.locator("body");
    await editorBody.click();
    await editorBody.press("Control+a");
    await editorBody.press("Backspace");
    await editorBody.pressSequentially(content);
    await expect(editorBody).toHaveText(content);
}
