import Inputmask from "inputmask";
window.Inputmask = Inputmask;

export const initMasks = () => {
    const cepInputs = document.querySelectorAll(".cep");
    if (cepInputs && cepInputs.length > 0) {
        Inputmask({
            mask: "99999-999",
            keepStatic: true,
            clearIncomplete: true,
            showMaskOnHover: false
        }).mask(cepInputs);
    }

    const phoneInputs = document.querySelectorAll(".telefone-fixo-celular");
    if (phoneInputs && phoneInputs.length > 0) {
        Inputmask({
            mask: ["(99) 9999-9999", "(99) 99999-9999"],
            keepStatic: true,
            clearIncomplete: true,
            showMaskOnHover: false
        }).mask(phoneInputs);
    }

    const cpfInputs = document.querySelectorAll(".cpf");
    if (cpfInputs && cpfInputs.length > 0) {
        Inputmask({
            mask: "999.999.999-99",
            keepStatic: true,
            clearIncomplete: false,
            showMaskOnHover: false,
        }).mask(cpfInputs);
    }

    const cnpjInputs = document.querySelectorAll(".cnpj");
    if (cnpjInputs && cnpjInputs.length > 0) {
        Inputmask({
            mask: "**.***.***/****-99",
            casing: "upper",
            keepStatic: true,
            clearIncomplete: false,
            showMaskOnHover: false,
        }).mask(cnpjInputs);
    }

    const cpfCnpjInputs = document.querySelectorAll(".cpf-cnpj");
    if (cpfCnpjInputs && cpfCnpjInputs.length > 0) {
        Inputmask({
            mask: ['999.999.999-99', '**.***.***/****-99'],
            casing: "upper",
            keepStatic: true,
            clearIncomplete: false,
            showMaskOnHover: false,
        }).mask(cpfCnpjInputs);
    }

    const anoInputs = document.querySelectorAll(".mask-ano");
    if (anoInputs.length > 0) {
        Inputmask({
            mask: "9999",
            placeholder: "0",
            greedy: true,
            clearMaskOnLostFocus: false,
            rightAlign: false,
        }).mask(anoInputs);
    }

    const moneyInputs = document.querySelectorAll(".money");
    if (moneyInputs && moneyInputs.length > 0) {
        Inputmask("currency", {
            alias: "numeric",
            groupSeparator: ".",
            radixPoint: ",",
            autoGroup: true,
            digits: 2,
            digitsOptional: false,
            placeholder: "0",
            rightAlign: false,
            allowMinus: false,
            prefix: "",
            unmaskAsNumber: true,
            removeMaskOnSubmit: true
        }).mask(moneyInputs);
    }

    const legislacaoInputs = document.querySelectorAll(".numero-legislacao");
    if (legislacaoInputs && legislacaoInputs.length > 0) {
        Inputmask({
            mask: "9999/99999",
            keepStatic: true,
            clearIncomplete: false,
            showMaskOnHover: false,
        }).mask(legislacaoInputs);
    }

    const customMasks = document.querySelectorAll(".js-custom-mask");
    customMasks.forEach(el => {
        const maskStr = el.dataset.customMask;
        if (maskStr) {
            Inputmask({
                mask: maskStr,
                keepStatic: true,
                clearIncomplete: false,
                showMaskOnHover: false,
            }).mask(el);
        }
    });
};
