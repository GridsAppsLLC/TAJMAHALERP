(function () {
'use strict';

var commonjsGlobal = typeof globalThis !== 'undefined' ? globalThis : typeof window !== 'undefined' ? window : typeof global !== 'undefined' ? global : typeof self !== 'undefined' ? self : {};

function createCommonjsModule(fn, module) {
	return module = { exports: {} }, fn(module, module.exports), module.exports;
}

var check = function (it) {
  return it && it.Math === Math && it;
};

// https://github.com/zloirock/core-js/issues/86#issuecomment-115759028
var globalThis_1 =
  // eslint-disable-next-line es/no-global-this -- safe
  check(typeof globalThis == 'object' && globalThis) ||
  check(typeof window == 'object' && window) ||
  // eslint-disable-next-line no-restricted-globals -- safe
  check(typeof self == 'object' && self) ||
  check(typeof commonjsGlobal == 'object' && commonjsGlobal) ||
  check(typeof commonjsGlobal == 'object' && commonjsGlobal) ||
  // eslint-disable-next-line no-new-func -- fallback
  (function () { return this; })() || Function('return this')();

var fails = function (exec) {
  try {
    return !!exec();
  } catch (error) {
    return true;
  }
};

// Detect IE8's incomplete defineProperty implementation
var descriptors = !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty({}, 1, { get: function () { return 7; } })[1] !== 7;
});

var functionBindNative = !fails(function () {
  // eslint-disable-next-line es/no-function-prototype-bind -- safe
  var test = function () { /* empty */ }.bind();
  // eslint-disable-next-line no-prototype-builtins -- safe
  return typeof test != 'function' || test.hasOwnProperty('prototype');
});

var call = Function.prototype.call;
// eslint-disable-next-line es/no-function-prototype-bind -- safe
var functionCall = functionBindNative ? call.bind(call) : function () {
  return call.apply(call, arguments);
};

var $propertyIsEnumerable = {}.propertyIsEnumerable;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// Nashorn ~ JDK8 bug
var NASHORN_BUG = getOwnPropertyDescriptor && !$propertyIsEnumerable.call({ 1: 2 }, 1);

// `Object.prototype.propertyIsEnumerable` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.propertyisenumerable
var f = NASHORN_BUG ? function propertyIsEnumerable(V) {
  var descriptor = getOwnPropertyDescriptor(this, V);
  return !!descriptor && descriptor.enumerable;
} : $propertyIsEnumerable;

var objectPropertyIsEnumerable = {
	f: f
};

var createPropertyDescriptor = function (bitmap, value) {
  return {
    enumerable: !(bitmap & 1),
    configurable: !(bitmap & 2),
    writable: !(bitmap & 4),
    value: value
  };
};

var FunctionPrototype = Function.prototype;
var call$1 = FunctionPrototype.call;
// eslint-disable-next-line es/no-function-prototype-bind -- safe
var uncurryThisWithBind = functionBindNative && FunctionPrototype.bind.bind(call$1, call$1);

var functionUncurryThis = functionBindNative ? uncurryThisWithBind : function (fn) {
  return function () {
    return call$1.apply(fn, arguments);
  };
};

var toString = functionUncurryThis({}.toString);
var stringSlice = functionUncurryThis(''.slice);

var classofRaw = function (it) {
  return stringSlice(toString(it), 8, -1);
};

var $Object = Object;
var split = functionUncurryThis(''.split);

// fallback for non-array-like ES3 and non-enumerable old V8 strings
var indexedObject = fails(function () {
  // throws an error in rhino, see https://github.com/mozilla/rhino/issues/346
  // eslint-disable-next-line no-prototype-builtins -- safe
  return !$Object('z').propertyIsEnumerable(0);
}) ? function (it) {
  return classofRaw(it) === 'String' ? split(it, '') : $Object(it);
} : $Object;

// we can't use just `it == null` since of `document.all` special case
// https://tc39.es/ecma262/#sec-IsHTMLDDA-internal-slot-aec
var isNullOrUndefined = function (it) {
  return it === null || it === undefined;
};

var $TypeError = TypeError;

// `RequireObjectCoercible` abstract operation
// https://tc39.es/ecma262/#sec-requireobjectcoercible
var requireObjectCoercible = function (it) {
  if (isNullOrUndefined(it)) throw new $TypeError("Can't call method on " + it);
  return it;
};

// toObject with fallback for non-array-like ES3 strings



var toIndexedObject = function (it) {
  return indexedObject(requireObjectCoercible(it));
};

// https://tc39.es/ecma262/#sec-IsHTMLDDA-internal-slot
var documentAll = typeof document == 'object' && document.all;

// `IsCallable` abstract operation
// https://tc39.es/ecma262/#sec-iscallable
// eslint-disable-next-line unicorn/no-typeof-undefined -- required for testing
var isCallable = typeof documentAll == 'undefined' && documentAll !== undefined ? function (argument) {
  return typeof argument == 'function' || argument === documentAll;
} : function (argument) {
  return typeof argument == 'function';
};

var isObject = function (it) {
  return typeof it == 'object' ? it !== null : isCallable(it);
};

var aFunction = function (argument) {
  return isCallable(argument) ? argument : undefined;
};

var getBuiltIn = function (namespace, method) {
  return arguments.length < 2 ? aFunction(globalThis_1[namespace]) : globalThis_1[namespace] && globalThis_1[namespace][method];
};

var objectIsPrototypeOf = functionUncurryThis({}.isPrototypeOf);

var navigator = globalThis_1.navigator;
var userAgent = navigator && navigator.userAgent;

var environmentUserAgent = userAgent ? String(userAgent) : '';

var process = globalThis_1.process;
var Deno = globalThis_1.Deno;
var versions = process && process.versions || Deno && Deno.version;
var v8 = versions && versions.v8;
var match, version;

if (v8) {
  match = v8.split('.');
  // in old Chrome, versions of V8 isn't V8 = Chrome / 10
  // but their correct versions are not interesting for us
  version = match[0] > 0 && match[0] < 4 ? 1 : +(match[0] + match[1]);
}

// BrowserFS NodeJS `process` polyfill incorrectly set `.v8` to `0.0`
// so check `userAgent` even if `.v8` exists, but 0
if (!version && environmentUserAgent) {
  match = environmentUserAgent.match(/Edge\/(\d+)/);
  if (!match || match[1] >= 74) {
    match = environmentUserAgent.match(/Chrome\/(\d+)/);
    if (match) version = +match[1];
  }
}

var environmentV8Version = version;

/* eslint-disable es/no-symbol -- required for testing */




var $String = globalThis_1.String;

// eslint-disable-next-line es/no-object-getownpropertysymbols -- required for testing
var symbolConstructorDetection = !!Object.getOwnPropertySymbols && !fails(function () {
  var symbol = Symbol('symbol detection');
  // Chrome 38 Symbol has incorrect toString conversion
  // `get-own-property-symbols` polyfill symbols converted to object are not Symbol instances
  // nb: Do not call `String` directly to avoid this being optimized out to `symbol+''` which will,
  // of course, fail.
  return !$String(symbol) || !(Object(symbol) instanceof Symbol) ||
    // Chrome 38-40 symbols are not inherited from DOM collections prototypes to instances
    !Symbol.sham && environmentV8Version && environmentV8Version < 41;
});

/* eslint-disable es/no-symbol -- required for testing */


var useSymbolAsUid = symbolConstructorDetection &&
  !Symbol.sham &&
  typeof Symbol.iterator == 'symbol';

var $Object$1 = Object;

var isSymbol = useSymbolAsUid ? function (it) {
  return typeof it == 'symbol';
} : function (it) {
  var $Symbol = getBuiltIn('Symbol');
  return isCallable($Symbol) && objectIsPrototypeOf($Symbol.prototype, $Object$1(it));
};

var $String$1 = String;

var tryToString = function (argument) {
  try {
    return $String$1(argument);
  } catch (error) {
    return 'Object';
  }
};

var $TypeError$1 = TypeError;

// `Assert: IsCallable(argument) is true`
var aCallable = function (argument) {
  if (isCallable(argument)) return argument;
  throw new $TypeError$1(tryToString(argument) + ' is not a function');
};

// `GetMethod` abstract operation
// https://tc39.es/ecma262/#sec-getmethod
var getMethod = function (V, P) {
  var func = V[P];
  return isNullOrUndefined(func) ? undefined : aCallable(func);
};

var $TypeError$2 = TypeError;

// `OrdinaryToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-ordinarytoprimitive
var ordinaryToPrimitive = function (input, pref) {
  var fn, val;
  if (pref === 'string' && isCallable(fn = input.toString) && !isObject(val = functionCall(fn, input))) return val;
  if (isCallable(fn = input.valueOf) && !isObject(val = functionCall(fn, input))) return val;
  if (pref !== 'string' && isCallable(fn = input.toString) && !isObject(val = functionCall(fn, input))) return val;
  throw new $TypeError$2("Can't convert object to primitive value");
};

var isPure = false;

// eslint-disable-next-line es/no-object-defineproperty -- safe
var defineProperty = Object.defineProperty;

var defineGlobalProperty = function (key, value) {
  try {
    defineProperty(globalThis_1, key, { value: value, configurable: true, writable: true });
  } catch (error) {
    globalThis_1[key] = value;
  } return value;
};

var sharedStore = createCommonjsModule(function (module) {




var SHARED = '__core-js_shared__';
var store = module.exports = globalThis_1[SHARED] || defineGlobalProperty(SHARED, {});

(store.versions || (store.versions = [])).push({
  version: '3.50.0',
  mode:  'global',
  copyright: '© 2013–2025 Denis Pushkarev (zloirock.ru), 2025–2026 CoreJS Company (core-js.io). All rights reserved.',
  license: 'https://github.com/zloirock/core-js/blob/v3.50.0/LICENSE',
  source: 'https://github.com/zloirock/core-js'
});
});

// eslint-disable-next-line es/no-object-create -- safe
var create = Object.create || Object;

var shared = function (key, value) {
  return sharedStore[key] || (sharedStore[key] = value || create(null));
};

var $Object$2 = Object;

// `ToObject` abstract operation
// https://tc39.es/ecma262/#sec-toobject
var toObject = function (argument) {
  return $Object$2(requireObjectCoercible(argument));
};

var hasOwnProperty = functionUncurryThis({}.hasOwnProperty);

// `HasOwnProperty` abstract operation
// https://tc39.es/ecma262/#sec-hasownproperty
// eslint-disable-next-line es/no-object-hasown -- safe
var hasOwnProperty_1 = Object.hasOwn || function hasOwn(it, key) {
  return hasOwnProperty(toObject(it), key);
};

var id = 0;
var postfix = Math.random();
var toString$1 = functionUncurryThis(1.1.toString);

var uid = function (key) {
  return 'Symbol(' + (key === undefined ? '' : key) + ')_' + toString$1(++id + postfix, 36);
};

var Symbol$1 = globalThis_1.Symbol;
var WellKnownSymbolsStore = shared('wks');
var createWellKnownSymbol = useSymbolAsUid ? Symbol$1['for'] || Symbol$1 : Symbol$1 && Symbol$1.withoutSetter || uid;

var wellKnownSymbol = function (name) {
  if (!hasOwnProperty_1(WellKnownSymbolsStore, name)) {
    WellKnownSymbolsStore[name] = symbolConstructorDetection && hasOwnProperty_1(Symbol$1, name)
      ? Symbol$1[name]
      : createWellKnownSymbol('Symbol.' + name);
  } return WellKnownSymbolsStore[name];
};

var $TypeError$3 = TypeError;
var TO_PRIMITIVE = wellKnownSymbol('toPrimitive');

// `ToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-toprimitive
var toPrimitive = function (input, pref) {
  if (!isObject(input) || isSymbol(input)) return input;
  var exoticToPrim = getMethod(input, TO_PRIMITIVE);
  var result;
  if (exoticToPrim) {
    if (pref === undefined) pref = 'default';
    result = functionCall(exoticToPrim, input, pref);
    if (!isObject(result) || isSymbol(result)) return result;
    throw new $TypeError$3("Can't convert object to primitive value");
  }
  if (pref === undefined) pref = 'number';
  return ordinaryToPrimitive(input, pref);
};

// `ToPropertyKey` abstract operation
// https://tc39.es/ecma262/#sec-topropertykey
var toPropertyKey = function (argument) {
  var key = toPrimitive(argument, 'string');
  return isSymbol(key) ? key : key + '';
};

var document$1 = globalThis_1.document;
// typeof document.createElement is 'object' in old IE
var EXISTS = isObject(document$1) && isObject(document$1.createElement);

var documentCreateElement = function (it) {
  return EXISTS ? document$1.createElement(it) : {};
};

// Thanks to IE8 for its funny defineProperty
var ie8DomDefine = !descriptors && !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty(documentCreateElement('div'), 'a', {
    get: function () { return 7; }
  }).a !== 7;
});

// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var $getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// `Object.getOwnPropertyDescriptor` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptor
var f$1 = descriptors ? $getOwnPropertyDescriptor : function getOwnPropertyDescriptor(O, P) {
  O = toIndexedObject(O);
  P = toPropertyKey(P);
  if (ie8DomDefine) try {
    return $getOwnPropertyDescriptor(O, P);
  } catch (error) { /* empty */ }
  if (hasOwnProperty_1(O, P)) return createPropertyDescriptor(!functionCall(objectPropertyIsEnumerable.f, O, P), O[P]);
};

var objectGetOwnPropertyDescriptor = {
	f: f$1
};

// V8 ~ Chrome 36-
// https://bugs.chromium.org/p/v8/issues/detail?id=3334
var v8PrototypeDefineBug = descriptors && fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty(function () { /* empty */ }, 'prototype', {
    value: 42,
    writable: false
  }).prototype !== 42;
});

var $String$2 = String;
var $TypeError$4 = TypeError;

// `Assert: Type(argument) is Object`
var anObject = function (argument) {
  if (isObject(argument)) return argument;
  throw new $TypeError$4($String$2(argument) + ' is not an object');
};

var $TypeError$5 = TypeError;
// eslint-disable-next-line es/no-object-defineproperty -- safe
var $defineProperty = Object.defineProperty;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var $getOwnPropertyDescriptor$1 = Object.getOwnPropertyDescriptor;
var ENUMERABLE = 'enumerable';
var CONFIGURABLE = 'configurable';
var WRITABLE = 'writable';

// `Object.defineProperty` method
// https://tc39.es/ecma262/#sec-object.defineproperty
var f$2 = descriptors ? v8PrototypeDefineBug ? function defineProperty(O, P, Attributes) {
  anObject(O);
  P = toPropertyKey(P);
  anObject(Attributes);
  if (typeof O === 'function' && P === 'prototype' && 'value' in Attributes && WRITABLE in Attributes && !Attributes[WRITABLE]) {
    var current = $getOwnPropertyDescriptor$1(O, P);
    if (current && current[WRITABLE]) {
      O[P] = Attributes.value;
      Attributes = {
        configurable: CONFIGURABLE in Attributes ? Attributes[CONFIGURABLE] : current[CONFIGURABLE],
        enumerable: ENUMERABLE in Attributes ? Attributes[ENUMERABLE] : current[ENUMERABLE],
        writable: false
      };
    }
  } return $defineProperty(O, P, Attributes);
} : $defineProperty : function defineProperty(O, P, Attributes) {
  anObject(O);
  P = toPropertyKey(P);
  anObject(Attributes);
  if (ie8DomDefine) try {
    return $defineProperty(O, P, Attributes);
  } catch (error) { /* empty */ }
  if ('get' in Attributes || 'set' in Attributes) throw new $TypeError$5('Accessors not supported');
  if ('value' in Attributes) O[P] = Attributes.value;
  return O;
};

var objectDefineProperty = {
	f: f$2
};

var createNonEnumerableProperty = descriptors ? function (object, key, value) {
  return objectDefineProperty.f(object, key, createPropertyDescriptor(1, value));
} : function (object, key, value) {
  object[key] = value;
  return object;
};

var FunctionPrototype$1 = Function.prototype;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getDescriptor = descriptors && Object.getOwnPropertyDescriptor;

var EXISTS$1 = hasOwnProperty_1(FunctionPrototype$1, 'name');
// additional protection from minified / mangled / dropped function names
var PROPER = EXISTS$1 && function something() { /* empty */ }.name === 'something';
var CONFIGURABLE$1 = EXISTS$1 && (!descriptors || (descriptors && getDescriptor(FunctionPrototype$1, 'name').configurable));

var functionName = {
  EXISTS: EXISTS$1,
  PROPER: PROPER,
  CONFIGURABLE: CONFIGURABLE$1
};

var functionToString = functionUncurryThis(Function.toString);

// this helper broken in `core-js@3.4.1-3.4.4`, so we can't use `shared` helper
if (!isCallable(sharedStore.inspectSource)) {
  sharedStore.inspectSource = function (it) {
    return functionToString(it);
  };
}

var inspectSource = sharedStore.inspectSource;

var WeakMap = globalThis_1.WeakMap;

var weakMapBasicDetection = isCallable(WeakMap) && /native code/.test(String(WeakMap));

var keys = shared('keys');

var sharedKey = function (key) {
  return keys[key] || (keys[key] = uid(key));
};

var hiddenKeys = {};

var OBJECT_ALREADY_INITIALIZED = 'Object already initialized';
var TypeError$1 = globalThis_1.TypeError;
var WeakMap$1 = globalThis_1.WeakMap;
var set, get, has;

var enforce = function (it) {
  return has(it) ? get(it) : set(it, {});
};

var getterFor = function (TYPE) {
  return function (it) {
    var state;
    if (!isObject(it) || (state = get(it)).type !== TYPE) {
      throw new TypeError$1('Incompatible receiver, ' + TYPE + ' required');
    } return state;
  };
};

if (weakMapBasicDetection || sharedStore.state) {
  var store = sharedStore.state || (sharedStore.state = new WeakMap$1());
  /* eslint-disable no-self-assign -- prototype methods protection */
  store.get = store.get;
  store.has = store.has;
  store.set = store.set;
  /* eslint-enable no-self-assign -- prototype methods protection */
  set = function (it, metadata) {
    if (store.has(it)) throw new TypeError$1(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    store.set(it, metadata);
    return metadata;
  };
  get = function (it) {
    return store.get(it) || {};
  };
  has = function (it) {
    return store.has(it);
  };
} else {
  var STATE = sharedKey('state');
  hiddenKeys[STATE] = true;
  set = function (it, metadata) {
    if (hasOwnProperty_1(it, STATE)) throw new TypeError$1(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    createNonEnumerableProperty(it, STATE, metadata);
    return metadata;
  };
  get = function (it) {
    return hasOwnProperty_1(it, STATE) ? it[STATE] : {};
  };
  has = function (it) {
    return hasOwnProperty_1(it, STATE);
  };
}

var internalState = {
  set: set,
  get: get,
  has: has,
  enforce: enforce,
  getterFor: getterFor
};

var makeBuiltIn_1 = createCommonjsModule(function (module) {





var CONFIGURABLE_FUNCTION_NAME = functionName.CONFIGURABLE;



var enforceInternalState = internalState.enforce;
var getInternalState = internalState.get;
var $String = String;
// eslint-disable-next-line es/no-object-defineproperty -- safe
var defineProperty = Object.defineProperty;
var stringSlice = functionUncurryThis(''.slice);
var replace = functionUncurryThis(''.replace);
var join = functionUncurryThis([].join);

var CONFIGURABLE_LENGTH = descriptors && !fails(function () {
  return defineProperty(function () { /* empty */ }, 'length', { value: 8 }).length !== 8;
});

var TEMPLATE = String(String).split('String');

var makeBuiltIn = module.exports = function (value, name, options) {
  if (stringSlice($String(name), 0, 7) === 'Symbol(') {
    name = '[' + replace($String(name), /^Symbol\(([^)]*)\).*$/, '$1') + ']';
  }
  if (options && options.getter) name = 'get ' + name;
  if (options && options.setter) name = 'set ' + name;
  if (!hasOwnProperty_1(value, 'name') || (CONFIGURABLE_FUNCTION_NAME && value.name !== name)) {
    if (descriptors) defineProperty(value, 'name', { value: name, configurable: true });
    else value.name = name;
  }
  if (CONFIGURABLE_LENGTH && options && hasOwnProperty_1(options, 'arity') && value.length !== options.arity) {
    defineProperty(value, 'length', { value: options.arity });
  }
  try {
    if (options && hasOwnProperty_1(options, 'constructor') && options.constructor) {
      if (descriptors) defineProperty(value, 'prototype', { writable: false });
    // in V8 ~ Chrome 53, prototypes of some methods, like `Array.prototype.values`, are non-writable
    } else if (value.prototype) value.prototype = undefined;
  } catch (error) { /* empty */ }
  var state = enforceInternalState(value);
  if (!hasOwnProperty_1(state, 'source')) {
    state.source = join(TEMPLATE, typeof name == 'string' ? name : '');
  } return value;
};

// add fake Function#toString for correct work wrapped methods / constructors with methods like LoDash isNative
// eslint-disable-next-line no-extend-native -- required
Function.prototype.toString = makeBuiltIn(function toString() {
  return isCallable(this) && getInternalState(this).source || inspectSource(this);
}, 'toString');
});

var defineBuiltIn = function (O, key, value, options) {
  if (!options) options = {};
  var simple = options.enumerable;
  var name = options.name !== undefined ? options.name : key;
  if (isCallable(value)) makeBuiltIn_1(value, name, options);
  if (options.global) {
    if (simple) O[key] = value;
    else defineGlobalProperty(key, value);
  } else {
    try {
      if (!options.unsafe) delete O[key];
      else if (O[key]) simple = true;
    } catch (error) { /* empty */ }
    if (simple) O[key] = value;
    else objectDefineProperty.f(O, key, {
      value: value,
      enumerable: false,
      configurable: !options.nonConfigurable,
      writable: !options.nonWritable
    });
  } return O;
};

var ceil = Math.ceil;
var floor = Math.floor;

// `Math.trunc` method
// https://tc39.es/ecma262/#sec-math.trunc
// eslint-disable-next-line es/no-math-trunc -- safe
var mathTrunc = Math.trunc || function trunc(x) {
  var n = +x;
  return (n > 0 ? floor : ceil)(n);
};

// `ToIntegerOrInfinity` abstract operation
// https://tc39.es/ecma262/#sec-tointegerorinfinity
var toIntegerOrInfinity = function (argument) {
  var number = +argument;
  // eslint-disable-next-line no-self-compare -- NaN check
  return number !== number || number === 0 ? 0 : mathTrunc(number);
};

var max = Math.max;
var min = Math.min;

// Helper for a popular repeating case of the spec:
// Let integer be ? ToInteger(index).
// If integer < 0, let result be max((length + integer), 0); else let result be min(integer, length).
var toAbsoluteIndex = function (index, length) {
  var integer = toIntegerOrInfinity(index);
  return integer < 0 ? max(integer + length, 0) : min(integer, length);
};

var min$1 = Math.min;

// `ToLength` abstract operation
// https://tc39.es/ecma262/#sec-tolength
var toLength = function (argument) {
  var len = toIntegerOrInfinity(argument);
  return len > 0 ? min$1(len, 0x1FFFFFFFFFFFFF) : 0; // 2 ** 53 - 1 == 9007199254740991
};

// `LengthOfArrayLike` abstract operation
// https://tc39.es/ecma262/#sec-lengthofarraylike
var lengthOfArrayLike = function (obj) {
  return toLength(obj.length);
};

// `Array.prototype.{ indexOf, includes }` methods implementation
var createMethod = function (IS_INCLUDES) {
  return function ($this, el, fromIndex) {
    var O = toIndexedObject($this);
    var length = lengthOfArrayLike(O);
    if (length === 0) return !IS_INCLUDES && -1;
    var index = toAbsoluteIndex(fromIndex, length);
    var value;
    // Array#includes uses SameValueZero equality algorithm
    // eslint-disable-next-line no-self-compare -- NaN check
    if (IS_INCLUDES && el !== el) while (length > index) {
      value = O[index++];
      // eslint-disable-next-line no-self-compare -- NaN check
      if (value !== value) return true;
    // Array#indexOf ignores holes, Array#includes - not
    } else for (;length > index; index++) {
      if ((IS_INCLUDES || index in O) && O[index] === el) return IS_INCLUDES || index || 0;
    } return !IS_INCLUDES && -1;
  };
};

var arrayIncludes = {
  // `Array.prototype.includes` method
  // https://tc39.es/ecma262/#sec-array.prototype.includes
  includes: createMethod(true),
  // `Array.prototype.indexOf` method
  // https://tc39.es/ecma262/#sec-array.prototype.indexof
  indexOf: createMethod(false)
};

var indexOf = arrayIncludes.indexOf;


var push = functionUncurryThis([].push);

var objectKeysInternal = function (object, names) {
  var O = toIndexedObject(object);
  var i = 0;
  var result = [];
  var key;
  for (key in O) !hasOwnProperty_1(hiddenKeys, key) && hasOwnProperty_1(O, key) && push(result, key);
  // Don't enum bug & hidden keys
  while (names.length > i) if (hasOwnProperty_1(O, key = names[i++])) {
    ~indexOf(result, key) || push(result, key);
  }
  return result;
};

// IE8- don't enum bug keys
var enumBugKeys = [
  'constructor',
  'hasOwnProperty',
  'isPrototypeOf',
  'propertyIsEnumerable',
  'toLocaleString',
  'toString',
  'valueOf'
];

var hiddenKeys$1 = enumBugKeys.concat('length', 'prototype');

// `Object.getOwnPropertyNames` method
// https://tc39.es/ecma262/#sec-object.getownpropertynames
// eslint-disable-next-line es/no-object-getownpropertynames -- safe
var f$3 = Object.getOwnPropertyNames || function getOwnPropertyNames(O) {
  return objectKeysInternal(O, hiddenKeys$1);
};

var objectGetOwnPropertyNames = {
	f: f$3
};

// eslint-disable-next-line es/no-object-getownpropertysymbols -- safe
var f$4 = Object.getOwnPropertySymbols;

var objectGetOwnPropertySymbols = {
	f: f$4
};

var concat = functionUncurryThis([].concat);

// all object keys, includes non-enumerable and symbols
var ownKeys = getBuiltIn('Reflect', 'ownKeys') || function ownKeys(it) {
  var keys = objectGetOwnPropertyNames.f(anObject(it));
  var getOwnPropertySymbols = objectGetOwnPropertySymbols.f;
  return getOwnPropertySymbols ? concat(keys, getOwnPropertySymbols(it)) : keys;
};

var copyConstructorProperties = function (target, source, exceptions) {
  var keys = ownKeys(source);
  var defineProperty = objectDefineProperty.f;
  var getOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
  for (var i = 0; i < keys.length; i++) {
    var key = keys[i];
    if (!hasOwnProperty_1(target, key) && !(exceptions && hasOwnProperty_1(exceptions, key))) {
      defineProperty(target, key, getOwnPropertyDescriptor(source, key));
    }
  }
};

var replacement = /#|\.prototype\./;

var isForced = function (feature, detection) {
  var value = data[normalize(feature)];
  return value === POLYFILL ? true
    : value === NATIVE ? false
    : isCallable(detection) ? fails(detection)
    : !!detection;
};

var normalize = isForced.normalize = function (string) {
  return String(string).replace(replacement, '.').toLowerCase();
};

var data = isForced.data = {};
var NATIVE = isForced.NATIVE = 'N';
var POLYFILL = isForced.POLYFILL = 'P';

var isForced_1 = isForced;

var getOwnPropertyDescriptor$1 = objectGetOwnPropertyDescriptor.f;






/*
  options.target         - name of the target object
  options.global         - target is the global object
  options.stat           - export as static methods of target
  options.proto          - export as prototype methods of target
  options.real           - real prototype method for the `pure` version
  options.forced         - export even if the native feature is available
  options.bind           - bind methods to the target, required for the `pure` version
  options.wrap           - wrap constructors to preventing global pollution, required for the `pure` version
  options.unsafe         - use the simple assignment of property instead of delete + defineProperty
  options.sham           - add a flag to not completely full polyfills
  options.enumerable     - export as enumerable property
  options.dontCallGetSet - prevent calling a getter on target
  options.name           - the .name of the function if it does not match the key
*/
var _export = function (options, source) {
  var TARGET = options.target;
  var GLOBAL = options.global;
  var STATIC = options.stat;
  var FORCED, target, key, targetProperty, sourceProperty, descriptor;
  if (GLOBAL) {
    target = globalThis_1;
  } else if (STATIC) {
    target = globalThis_1[TARGET] || defineGlobalProperty(TARGET, {});
  } else {
    target = globalThis_1[TARGET] && globalThis_1[TARGET].prototype;
  }
  if (target) for (key in source) {
    sourceProperty = source[key];
    if (options.dontCallGetSet) {
      descriptor = getOwnPropertyDescriptor$1(target, key);
      targetProperty = descriptor && descriptor.value;
    } else targetProperty = target[key];
    FORCED = isForced_1(GLOBAL ? key : TARGET + (STATIC ? '.' : '#') + key, options.forced);
    // contained in target
    if (!FORCED && targetProperty !== undefined) {
      if (typeof sourceProperty == typeof targetProperty) continue;
      copyConstructorProperties(sourceProperty, targetProperty);
    }
    // add a flag to not completely full polyfills
    if (options.sham || (targetProperty && targetProperty.sham)) {
      createNonEnumerableProperty(sourceProperty, 'sham', true);
    }
    defineBuiltIn(target, key, sourceProperty, options);
  }
};

var TO_STRING_TAG = wellKnownSymbol('toStringTag');
var test = {};
// eslint-disable-next-line unicorn/no-immediate-mutation -- ES3 syntax limitation
test[TO_STRING_TAG] = 'z';

var toStringTagSupport = String(test) === '[object z]';

var TO_STRING_TAG$1 = wellKnownSymbol('toStringTag');
var $Object$3 = Object;

// ES3 wrong here
var CORRECT_ARGUMENTS = classofRaw(function () { return arguments; }()) === 'Arguments';

// fallback for IE11 Script Access Denied error
var tryGet = function (it, key) {
  try {
    return it[key];
  } catch (error) { /* empty */ }
};

// getting tag from ES6+ `Object.prototype.toString`
var classof = toStringTagSupport ? classofRaw : function (it) {
  var O, tag, result;
  return it === undefined ? 'Undefined' : it === null ? 'Null'
    // @@toStringTag case
    : typeof (tag = tryGet(O = $Object$3(it), TO_STRING_TAG$1)) == 'string' ? tag
    // builtinTag case
    : CORRECT_ARGUMENTS ? classofRaw(O)
    // ES3 arguments fallback
    : (result = classofRaw(O)) === 'Object' && isCallable(O.callee) ? 'Arguments' : result;
};

var $String$3 = String;

var toString_1 = function (argument) {
  if (classof(argument) === 'Symbol') throw new TypeError('Cannot convert a Symbol value to a string');
  return $String$3(argument);
};

// `Object.keys` method
// https://tc39.es/ecma262/#sec-object.keys
// eslint-disable-next-line es/no-object-keys -- safe
var objectKeys = Object.keys || function keys(O) {
  return objectKeysInternal(O, enumBugKeys);
};

// `Object.defineProperties` method
// https://tc39.es/ecma262/#sec-object.defineproperties
// eslint-disable-next-line es/no-object-defineproperties -- safe
var f$5 = descriptors && !v8PrototypeDefineBug ? Object.defineProperties : function defineProperties(O, Properties) {
  anObject(O);
  var props = toIndexedObject(Properties);
  var keys = objectKeys(Properties);
  var length = keys.length;
  var index = 0;
  var key;
  while (length > index) objectDefineProperty.f(O, key = keys[index++], props[key]);
  return O;
};

var objectDefineProperties = {
	f: f$5
};

var html = getBuiltIn('document', 'documentElement');

/* global ActiveXObject -- old IE, WSH */








var GT = '>';
var LT = '<';
var PROTOTYPE = 'prototype';
var SCRIPT = 'script';
var IE_PROTO = sharedKey('IE_PROTO');

var EmptyConstructor = function () { /* empty */ };

var scriptTag = function (content) {
  return LT + SCRIPT + GT + content + LT + '/' + SCRIPT + GT;
};

// Create object with fake `null` prototype: use ActiveX Object with cleared prototype
var NullProtoObjectViaActiveX = function (activeXDocument) {
  activeXDocument.write(scriptTag(''));
  activeXDocument.close();
  var temp = activeXDocument.parentWindow.Object;
  // eslint-disable-next-line no-useless-assignment -- avoid memory leak
  activeXDocument = null;
  return temp;
};

// Create object with fake `null` prototype: use iframe Object with cleared prototype
var NullProtoObjectViaIFrame = function () {
  // Thrash, waste and sodomy: IE GC bug
  var iframe = documentCreateElement('iframe');
  var JS = 'java' + SCRIPT + ':';
  var iframeDocument;
  iframe.style.display = 'none';
  html.appendChild(iframe);
  // https://github.com/zloirock/core-js/issues/475
  iframe.src = String(JS);
  iframeDocument = iframe.contentWindow.document;
  iframeDocument.open();
  iframeDocument.write(scriptTag('document.F=Object'));
  iframeDocument.close();
  return iframeDocument.F;
};

// Check for document.domain and active x support
// No need to use active x approach when document.domain is not set
// see https://github.com/es-shims/es5-shim/issues/150
// variation of https://github.com/kitcambridge/es5-shim/commit/4f738ac066346
// avoid IE GC bug
var activeXDocument;
var NullProtoObject = function () {
  try {
    activeXDocument = new ActiveXObject('htmlfile');
  } catch (error) { /* ignore */ }
  NullProtoObject = typeof document != 'undefined'
    ? document.domain && activeXDocument
      ? NullProtoObjectViaActiveX(activeXDocument) // old IE
      : NullProtoObjectViaIFrame()
    : NullProtoObjectViaActiveX(activeXDocument); // WSH
  var length = enumBugKeys.length;
  while (length--) delete NullProtoObject[PROTOTYPE][enumBugKeys[length]];
  return NullProtoObject();
};

hiddenKeys[IE_PROTO] = true;

// `Object.create` method
// https://tc39.es/ecma262/#sec-object.create
// eslint-disable-next-line es/no-object-create -- safe
var objectCreate = Object.create || function create(O, Properties) {
  var result;
  if (O !== null) {
    EmptyConstructor[PROTOTYPE] = anObject(O);
    result = new EmptyConstructor();
    EmptyConstructor[PROTOTYPE] = null;
    // add "__proto__" for Object.getPrototypeOf polyfill
    result[IE_PROTO] = O;
  } else result = NullProtoObject();
  return Properties === undefined ? result : objectDefineProperties.f(result, Properties);
};

var arraySlice = functionUncurryThis([].slice);

/* eslint-disable es/no-object-getownpropertynames -- safe */


var $getOwnPropertyNames = objectGetOwnPropertyNames.f;


var windowNames = typeof window == 'object' && window && Object.getOwnPropertyNames
  ? Object.getOwnPropertyNames(window) : [];

var getWindowNames = function (it) {
  try {
    return $getOwnPropertyNames(it);
  } catch (error) {
    return arraySlice(windowNames);
  }
};

// fallback for IE11 buggy Object.getOwnPropertyNames with iframe and window
var f$6 = function getOwnPropertyNames(it) {
  return windowNames && classofRaw(it) === 'Window'
    ? getWindowNames(it)
    : $getOwnPropertyNames(toIndexedObject(it));
};

var objectGetOwnPropertyNamesExternal = {
	f: f$6
};

var defineBuiltInAccessor = function (target, name, descriptor) {
  if (descriptor.get) makeBuiltIn_1(descriptor.get, name, { getter: true });
  if (descriptor.set) makeBuiltIn_1(descriptor.set, name, { setter: true });
  return objectDefineProperty.f(target, name, descriptor);
};

var f$7 = wellKnownSymbol;

var wellKnownSymbolWrapped = {
	f: f$7
};

var path = globalThis_1;

var defineProperty$1 = objectDefineProperty.f;

var wellKnownSymbolDefine = function (NAME) {
  var Symbol = path.Symbol || (path.Symbol = {});
  if (!hasOwnProperty_1(Symbol, NAME)) defineProperty$1(Symbol, NAME, {
    value: wellKnownSymbolWrapped.f(NAME)
  });
};

var symbolDefineToPrimitive = function () {
  var Symbol = getBuiltIn('Symbol');
  var SymbolPrototype = Symbol && Symbol.prototype;
  var valueOf = SymbolPrototype && SymbolPrototype.valueOf;
  var TO_PRIMITIVE = wellKnownSymbol('toPrimitive');

  if (SymbolPrototype && !SymbolPrototype[TO_PRIMITIVE]) {
    // `Symbol.prototype[@@toPrimitive]` method
    // https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
    // eslint-disable-next-line no-unused-vars -- required for .length
    defineBuiltIn(SymbolPrototype, TO_PRIMITIVE, function (hint) {
      return functionCall(valueOf, this);
    }, { arity: 1 });
  }
};

var defineProperty$2 = objectDefineProperty.f;



var TO_STRING_TAG$2 = wellKnownSymbol('toStringTag');

var setToStringTag = function (target, TAG, STATIC) {
  if (target && !STATIC) target = target.prototype;
  if (target && !hasOwnProperty_1(target, TO_STRING_TAG$2)) {
    defineProperty$2(target, TO_STRING_TAG$2, { configurable: true, value: TAG });
  }
};

var functionUncurryThisClause = function (fn) {
  // Nashorn bug:
  //   https://github.com/zloirock/core-js/issues/1128
  //   https://github.com/zloirock/core-js/issues/1130
  if (classofRaw(fn) === 'Function') return functionUncurryThis(fn);
};

var bind = functionUncurryThisClause(functionUncurryThisClause.bind);

// optional / simple context binding
var functionBindContext = function (fn, that) {
  aCallable(fn);
  return that === undefined ? fn : functionBindNative ? bind(fn, that) : function (/* ...args */) {
    return fn.apply(that, arguments);
  };
};

// `IsArray` abstract operation
// https://tc39.es/ecma262/#sec-isarray
// eslint-disable-next-line es/no-array-isarray -- safe
var isArray = Array.isArray || function isArray(argument) {
  return classofRaw(argument) === 'Array';
};

var noop = function () { /* empty */ };
var construct = getBuiltIn('Reflect', 'construct');
var constructorRegExp = /^\s*(?:class|function)\b/;
var exec = functionUncurryThis(constructorRegExp.exec);
var INCORRECT_TO_STRING = !constructorRegExp.test(noop);

var isConstructorModern = function isConstructor(argument) {
  if (!isCallable(argument)) return false;
  try {
    construct(noop, [], argument);
    return true;
  } catch (error) {
    return false;
  }
};

var isConstructorLegacy = function isConstructor(argument) {
  if (!isCallable(argument)) return false;
  switch (classof(argument)) {
    case 'AsyncFunction':
    case 'GeneratorFunction':
    case 'AsyncGeneratorFunction': return false;
  }
  try {
    // we can't check .prototype since constructors produced by .bind haven't it
    // `Function#toString` throws on some built-it function in some legacy engines
    // (for example, `DOMQuad` and similar in FF41-)
    return INCORRECT_TO_STRING || !!exec(constructorRegExp, inspectSource(argument));
  } catch (error) {
    return true;
  }
};

isConstructorLegacy.sham = true;

// `IsConstructor` abstract operation
// https://tc39.es/ecma262/#sec-isconstructor
var isConstructor = !construct || fails(function () {
  var called;
  return isConstructorModern(isConstructorModern.call)
    || !isConstructorModern(Object)
    || !isConstructorModern(function () { called = true; })
    || called;
}) ? isConstructorLegacy : isConstructorModern;

var SPECIES = wellKnownSymbol('species');
var $Array = Array;

// a part of `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesConstructor = function (originalArray) {
  var C;
  if (isArray(originalArray)) {
    C = originalArray.constructor;
    // cross-realm fallback
    if (isConstructor(C) && (C === $Array || isArray(C.prototype))) C = undefined;
    else if (isObject(C)) {
      C = C[SPECIES];
      if (C === null) C = undefined;
    }
  } return C === undefined ? $Array : C;
};

// `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesCreate = function (originalArray, length) {
  return new (arraySpeciesConstructor(originalArray))(length === 0 ? 0 : length);
};

var createProperty = function (object, key, value) {
  if (descriptors) objectDefineProperty.f(object, key, createPropertyDescriptor(0, value));
  else object[key] = value;
};

// `Array.prototype.{ forEach, map, filter, some, every, find, findIndex, filterReject }` methods implementation
var createMethod$1 = function (TYPE) {
  var IS_MAP = TYPE === 1;
  var IS_FILTER = TYPE === 2;
  var IS_SOME = TYPE === 3;
  var IS_EVERY = TYPE === 4;
  var IS_FIND_INDEX = TYPE === 6;
  var IS_FILTER_REJECT = TYPE === 7;
  var NO_HOLES = TYPE === 5 || IS_FIND_INDEX;
  return function ($this, callbackfn, that) {
    var O = toObject($this);
    var self = indexedObject(O);
    var length = lengthOfArrayLike(self);
    var boundFunction = functionBindContext(callbackfn, that);
    var index = 0;
    var resIndex = 0;
    var target = IS_MAP ? arraySpeciesCreate($this, length) : IS_FILTER || IS_FILTER_REJECT ? arraySpeciesCreate($this, 0) : undefined;
    var value, result;
    for (;length > index; index++) if (NO_HOLES || index in self) {
      value = self[index];
      result = boundFunction(value, index, O);
      if (TYPE) {
        if (IS_MAP) createProperty(target, index, result);    // map
        else if (result) switch (TYPE) {
          case 3: return true;                                // some
          case 5: return value;                               // find
          case 6: return index;                               // findIndex
          case 2: createProperty(target, resIndex++, value);  // filter
        } else switch (TYPE) {
          case 4: return false;                               // every
          case 7: createProperty(target, resIndex++, value);  // filterReject
        }
      }
    }
    return IS_FIND_INDEX ? -1 : IS_SOME || IS_EVERY ? IS_EVERY : target;
  };
};

var arrayIteration = {
  // `Array.prototype.forEach` method
  // https://tc39.es/ecma262/#sec-array.prototype.foreach
  forEach: createMethod$1(0),
  // `Array.prototype.map` method
  // https://tc39.es/ecma262/#sec-array.prototype.map
  map: createMethod$1(1),
  // `Array.prototype.filter` method
  // https://tc39.es/ecma262/#sec-array.prototype.filter
  filter: createMethod$1(2),
  // `Array.prototype.some` method
  // https://tc39.es/ecma262/#sec-array.prototype.some
  some: createMethod$1(3),
  // `Array.prototype.every` method
  // https://tc39.es/ecma262/#sec-array.prototype.every
  every: createMethod$1(4),
  // `Array.prototype.find` method
  // https://tc39.es/ecma262/#sec-array.prototype.find
  find: createMethod$1(5),
  // `Array.prototype.findIndex` method
  // https://tc39.es/ecma262/#sec-array.prototype.findIndex
  findIndex: createMethod$1(6),
  // `Array.prototype.filterReject` method
  // https://github.com/tc39/proposal-array-filtering
  filterReject: createMethod$1(7)
};

var $forEach = arrayIteration.forEach;

var HIDDEN = sharedKey('hidden');
var SYMBOL = 'Symbol';
var PROTOTYPE$1 = 'prototype';

var setInternalState = internalState.set;
var getInternalState = internalState.getterFor(SYMBOL);

var ObjectPrototype = Object[PROTOTYPE$1];
var $Symbol = globalThis_1.Symbol;
var SymbolPrototype = $Symbol && $Symbol[PROTOTYPE$1];
var RangeError = globalThis_1.RangeError;
var TypeError$2 = globalThis_1.TypeError;
var QObject = globalThis_1.QObject;
var nativeGetOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
var nativeDefineProperty = objectDefineProperty.f;
var nativeGetOwnPropertyNames = objectGetOwnPropertyNamesExternal.f;
var nativePropertyIsEnumerable = objectPropertyIsEnumerable.f;
var push$1 = functionUncurryThis([].push);

var AllSymbols = shared('symbols');
var ObjectPrototypeSymbols = shared('op-symbols');
var WellKnownSymbolsStore$1 = shared('wks');

// Don't use setters in Qt Script, https://github.com/zloirock/core-js/issues/173
var USE_SETTER = !QObject || !QObject[PROTOTYPE$1] || !QObject[PROTOTYPE$1].findChild;

// fallback for old Android, https://code.google.com/p/v8/issues/detail?id=687
var fallbackDefineProperty = function (O, P, Attributes) {
  var ObjectPrototypeDescriptor = nativeGetOwnPropertyDescriptor(ObjectPrototype, P);
  if (ObjectPrototypeDescriptor) delete ObjectPrototype[P];
  nativeDefineProperty(O, P, Attributes);
  if (ObjectPrototypeDescriptor && O !== ObjectPrototype) {
    nativeDefineProperty(ObjectPrototype, P, ObjectPrototypeDescriptor);
  } return O;
};

var setSymbolDescriptor = descriptors && fails(function () {
  return objectCreate(nativeDefineProperty({}, 'a', {
    get: function () { return nativeDefineProperty(this, 'a', { value: 7 }).a; }
  })).a !== 7;
}) ? fallbackDefineProperty : nativeDefineProperty;

var wrap = function (tag, description) {
  var symbol = AllSymbols[tag] = objectCreate(SymbolPrototype);
  setInternalState(symbol, {
    type: SYMBOL,
    tag: tag,
    description: description
  });
  if (!descriptors) symbol.description = description;
  return symbol;
};

var $defineProperty$1 = function defineProperty(O, P, Attributes) {
  if (O === ObjectPrototype) $defineProperty$1(ObjectPrototypeSymbols, P, Attributes);
  anObject(O);
  var key = toPropertyKey(P);
  anObject(Attributes);
  if (hasOwnProperty_1(AllSymbols, key)) {
    // first definition - default non-enumerable; redefinition - preserve existing state
    if (!('enumerable' in Attributes) ? !hasOwnProperty_1(O, key) || (hasOwnProperty_1(O, HIDDEN) && O[HIDDEN][key]) : !Attributes.enumerable) {
      if (!hasOwnProperty_1(O, HIDDEN)) nativeDefineProperty(O, HIDDEN, createPropertyDescriptor(1, objectCreate(null)));
      O[HIDDEN][key] = true;
    } else {
      if (hasOwnProperty_1(O, HIDDEN) && O[HIDDEN][key]) O[HIDDEN][key] = false;
      Attributes = objectCreate(Attributes, { enumerable: createPropertyDescriptor(0, false) });
    } return setSymbolDescriptor(O, key, Attributes);
  } return nativeDefineProperty(O, key, Attributes);
};

var $defineProperties = function defineProperties(O, Properties) {
  anObject(O);
  var properties = toIndexedObject(Properties);
  var keys = objectKeys(properties).concat($getOwnPropertySymbols(properties));
  $forEach(keys, function (key) {
    if (!descriptors || functionCall($propertyIsEnumerable$1, properties, key)) $defineProperty$1(O, key, properties[key]);
  });
  return O;
};

var $create = function create(O, Properties) {
  return Properties === undefined ? objectCreate(O) : $defineProperties(objectCreate(O), Properties);
};

var $propertyIsEnumerable$1 = function propertyIsEnumerable(V) {
  var P = toPropertyKey(V);
  var enumerable = functionCall(nativePropertyIsEnumerable, this, P);
  if (this === ObjectPrototype && hasOwnProperty_1(AllSymbols, P) && !hasOwnProperty_1(ObjectPrototypeSymbols, P)) return false;
  return enumerable || !hasOwnProperty_1(this, P) || !hasOwnProperty_1(AllSymbols, P) || hasOwnProperty_1(this, HIDDEN) && this[HIDDEN][P]
    ? enumerable : true;
};

var $getOwnPropertyDescriptor$2 = function getOwnPropertyDescriptor(O, P) {
  var it = toIndexedObject(O);
  var key = toPropertyKey(P);
  if (it === ObjectPrototype && hasOwnProperty_1(AllSymbols, key) && !hasOwnProperty_1(ObjectPrototypeSymbols, key)) return;
  var descriptor = nativeGetOwnPropertyDescriptor(it, key);
  if (descriptor && hasOwnProperty_1(AllSymbols, key) && !(hasOwnProperty_1(it, HIDDEN) && it[HIDDEN][key])) {
    descriptor.enumerable = true;
  }
  return descriptor;
};

var $getOwnPropertyNames$1 = function getOwnPropertyNames(O) {
  var names = nativeGetOwnPropertyNames(toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (!hasOwnProperty_1(AllSymbols, key) && !hasOwnProperty_1(hiddenKeys, key)) push$1(result, key);
  });
  return result;
};

var $getOwnPropertySymbols = function (O) {
  var IS_OBJECT_PROTOTYPE = O === ObjectPrototype;
  var names = nativeGetOwnPropertyNames(IS_OBJECT_PROTOTYPE ? ObjectPrototypeSymbols : toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (hasOwnProperty_1(AllSymbols, key) && (!IS_OBJECT_PROTOTYPE || hasOwnProperty_1(ObjectPrototype, key))) {
      push$1(result, AllSymbols[key]);
    }
  });
  return result;
};

// `Symbol` constructor
// https://tc39.es/ecma262/#sec-symbol-constructor
if (!symbolConstructorDetection) {
  $Symbol = function Symbol() {
    if (objectIsPrototypeOf(SymbolPrototype, this)) throw new TypeError$2('Symbol is not a constructor');
    var description = !arguments.length || arguments[0] === undefined ? undefined : toString_1(arguments[0]);
    var tag = uid(description);
    var setter = function (value) {
      var $this = this === undefined ? globalThis_1 : this;
      if ($this === ObjectPrototype) functionCall(setter, ObjectPrototypeSymbols, value);
      if (hasOwnProperty_1($this, HIDDEN) && hasOwnProperty_1($this[HIDDEN], tag)) $this[HIDDEN][tag] = false;
      var descriptor = createPropertyDescriptor(1, value);
      try {
        setSymbolDescriptor($this, tag, descriptor);
      } catch (error) {
        if (!(error instanceof RangeError)) throw error;
        fallbackDefineProperty($this, tag, descriptor);
      }
    };
    if (descriptors && USE_SETTER) setSymbolDescriptor(ObjectPrototype, tag, { configurable: true, set: setter });
    return wrap(tag, description);
  };

  SymbolPrototype = $Symbol[PROTOTYPE$1];

  defineBuiltIn(SymbolPrototype, 'toString', function toString() {
    return getInternalState(this).tag;
  });

  defineBuiltIn($Symbol, 'withoutSetter', function (description) {
    return wrap(uid(description), description);
  });

  objectPropertyIsEnumerable.f = $propertyIsEnumerable$1;
  objectDefineProperty.f = $defineProperty$1;
  objectDefineProperties.f = $defineProperties;
  objectGetOwnPropertyDescriptor.f = $getOwnPropertyDescriptor$2;
  objectGetOwnPropertyNames.f = objectGetOwnPropertyNamesExternal.f = $getOwnPropertyNames$1;
  objectGetOwnPropertySymbols.f = $getOwnPropertySymbols;

  wellKnownSymbolWrapped.f = function (name) {
    return wrap(wellKnownSymbol(name), name);
  };

  if (descriptors) {
    // https://tc39.es/ecma262/#sec-symbol.prototype.description
    defineBuiltInAccessor(SymbolPrototype, 'description', {
      configurable: true,
      get: function description() {
        return getInternalState(this).description;
      }
    });
    {
      defineBuiltIn(ObjectPrototype, 'propertyIsEnumerable', $propertyIsEnumerable$1, { unsafe: true });
    }
  }
}

_export({ global: true, constructor: true, wrap: true, forced: !symbolConstructorDetection, sham: !symbolConstructorDetection }, {
  Symbol: $Symbol
});

$forEach(objectKeys(WellKnownSymbolsStore$1), function (name) {
  wellKnownSymbolDefine(name);
});

_export({ target: SYMBOL, stat: true, forced: !symbolConstructorDetection }, {
  useSetter: function () { USE_SETTER = true; },
  useSimple: function () { USE_SETTER = false; }
});

_export({ target: 'Object', stat: true, forced: !symbolConstructorDetection, sham: !descriptors }, {
  // `Object.create` method
  // https://tc39.es/ecma262/#sec-object.create
  create: $create,
  // `Object.defineProperty` method
  // https://tc39.es/ecma262/#sec-object.defineproperty
  defineProperty: $defineProperty$1,
  // `Object.defineProperties` method
  // https://tc39.es/ecma262/#sec-object.defineproperties
  defineProperties: $defineProperties,
  // `Object.getOwnPropertyDescriptor` method
  // https://tc39.es/ecma262/#sec-object.getownpropertydescriptors
  getOwnPropertyDescriptor: $getOwnPropertyDescriptor$2
});

_export({ target: 'Object', stat: true, forced: !symbolConstructorDetection }, {
  // `Object.getOwnPropertyNames` method
  // https://tc39.es/ecma262/#sec-object.getownpropertynames
  getOwnPropertyNames: $getOwnPropertyNames$1
});

// `Symbol.prototype[@@toPrimitive]` method
// https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
symbolDefineToPrimitive();

// `Symbol.prototype[@@toStringTag]` property
// https://tc39.es/ecma262/#sec-symbol.prototype-@@tostringtag
setToStringTag($Symbol, SYMBOL);

hiddenKeys[HIDDEN] = true;

/* eslint-disable es/no-symbol -- safe */
var symbolRegistryDetection = symbolConstructorDetection && !!Symbol['for'] && !!Symbol.keyFor;

var StringToSymbolRegistry = shared('string-to-symbol-registry');
var SymbolToStringRegistry = shared('symbol-to-string-registry');

// `Symbol.for` method
// https://tc39.es/ecma262/#sec-symbol.for
_export({ target: 'Symbol', stat: true, forced: !symbolRegistryDetection }, {
  'for': function (key) {
    var string = toString_1(key);
    if (hasOwnProperty_1(StringToSymbolRegistry, string)) return StringToSymbolRegistry[string];
    var symbol = getBuiltIn('Symbol')(string);
    StringToSymbolRegistry[string] = symbol;
    SymbolToStringRegistry[symbol] = string;
    return symbol;
  }
});

var SymbolToStringRegistry$1 = shared('symbol-to-string-registry');

// `Symbol.keyFor` method
// https://tc39.es/ecma262/#sec-symbol.keyfor
_export({ target: 'Symbol', stat: true, forced: !symbolRegistryDetection }, {
  keyFor: function keyFor(sym) {
    if (!isSymbol(sym)) throw new TypeError(tryToString(sym) + ' is not a symbol');
    if (hasOwnProperty_1(SymbolToStringRegistry$1, sym)) return SymbolToStringRegistry$1[sym];
  }
});

var getInternalState$1 = internalState.get;

var isRawJson = function isRawJSON(O) {
  if (!isObject(O)) return false;
  var state = getInternalState$1(O);
  return !!state && state.type === 'RawJSON';
};

// `thisNumberValue` abstract operation
// https://tc39.es/ecma262/#sec-thisnumbervalue
var thisNumberValue = functionUncurryThis(1.1.valueOf);

var $SyntaxError = SyntaxError;
var $parseInt = parseInt;
var fromCharCode = String.fromCharCode;
var at = functionUncurryThis(''.charAt);
var slice = functionUncurryThis(''.slice);
var exec$1 = functionUncurryThis(/./.exec);

var codePoints = {
  '\\"': '"',
  '\\\\': '\\',
  '\\/': '/',
  '\\b': '\b',
  '\\f': '\f',
  '\\n': '\n',
  '\\r': '\r',
  '\\t': '\t'
};

var IS_4_HEX_DIGITS = /^[\da-f]{4}$/i;
// eslint-disable-next-line regexp/no-control-character -- safe
var IS_C0_CONTROL_CODE = /^[\u0000-\u001F]$/;

var parseJsonString = function (source, i) {
  var unterminated = true;
  var value = '';
  while (i < source.length) {
    var chr = at(source, i);
    if (chr === '\\') {
      var twoChars = slice(source, i, i + 2);
      if (hasOwnProperty_1(codePoints, twoChars)) {
        value += codePoints[twoChars];
        i += 2;
      } else if (twoChars === '\\u') {
        i += 2;
        var fourHexDigits = slice(source, i, i + 4);
        if (!exec$1(IS_4_HEX_DIGITS, fourHexDigits)) throw new $SyntaxError('Bad Unicode escape at: ' + i);
        value += fromCharCode($parseInt(fourHexDigits, 16));
        i += 4;
      } else throw new $SyntaxError('Unknown escape sequence: "' + twoChars + '"');
    } else if (chr === '"') {
      unterminated = false;
      i++;
      break;
    } else {
      if (exec$1(IS_C0_CONTROL_CODE, chr)) throw new $SyntaxError('Bad control character in string literal at: ' + i);
      value += chr;
      i++;
    }
  }
  if (unterminated) throw new $SyntaxError('Unterminated string at: ' + i);
  return { value: value, end: i };
};

/* eslint-disable es/no-json -- safe */


var nativeRawJson = !fails(function () {
  var unsafeInt = '9007199254740993';
  // eslint-disable-next-line es/no-json-rawjson -- feature detection
  var raw = JSON.rawJSON(unsafeInt);
  // eslint-disable-next-line es/no-json-israwjson -- feature detection
  return !JSON.isRawJSON(raw) || JSON.stringify(raw) !== unsafeInt;
});

var includes = arrayIncludes.includes;







var $String$4 = String;
var $TypeError$6 = TypeError;
var $stringify = getBuiltIn('JSON', 'stringify');
var $BigInt = getBuiltIn('BigInt');
var stringValueOf = functionUncurryThis(''.valueOf);
var booleanValueOf = functionUncurryThis(true.valueOf);
var bigIntValueOf = $BigInt && functionUncurryThis($BigInt.prototype.valueOf);
var exec$2 = functionUncurryThis(/./.exec);
var charAt = functionUncurryThis(''.charAt);
var charCodeAt = functionUncurryThis(''.charCodeAt);
var replace = functionUncurryThis(''.replace);
var slice$1 = functionUncurryThis(''.slice);
var push$2 = functionUncurryThis([].push);
var pop = functionUncurryThis([].pop);
var numberToString = functionUncurryThis(1.1.toString);

var surrogates = /[\uD800-\uDFFF]/g;
var leadingSurrogates = /^[\uD800-\uDBFF]$/;
var trailingSurrogates = /^[\uDC00-\uDFFF]$/;
var digits = /^\d+$/;

// a placeholder of a raw JSON value
var RAW_MARK = uid();
// a prefix of keys of a reordered object, see `createOrderedObject`
var KEY_MARK = uid();
// the last key of a reordered object, marks the end of its serialization
var END_MARK = uid();
var RAW_MARK_LENGTH = RAW_MARK.length;
var KEY_MARK_LENGTH = KEY_MARK.length;

var WRONG_SYMBOLS_CONVERSION = !symbolConstructorDetection || fails(function () {
  var symbol = getBuiltIn('Symbol')('stringify detection');
  // MS Edge converts symbol values to JSON as {}
  return $stringify([symbol]) !== '[null]'
    // WebKit converts symbol values to JSON as null
    || $stringify({ a: symbol }) !== '{}'
    // V8 throws on boxed symbols
    || $stringify(Object(symbol)) !== '{}';
});

// https://github.com/tc39/proposal-well-formed-stringify
var ILL_FORMED_UNICODE = fails(function () {
  return $stringify('\uDF06\uD834') !== '"\\udf06\\ud834"'
    || $stringify('\uDEAD') !== '"\\udead"';
});

var isRawJSONValue = nativeRawJson ? getBuiltIn('JSON', 'isRawJSON') : isRawJson;

var stringifyWithProperSymbolsConversion = WRONG_SYMBOLS_CONVERSION ? function (it, replacer, space) {
  return $stringify(it, function (key, value) {
    var replaced = functionCall(replacer, this, key, value);
    if (!isSymbol(replaced)) return replaced;
  }, space);
} : $stringify;

var fixIllFormedJSON = function (match, offset, string) {
  var prev = charAt(string, offset - 1);
  var next = charAt(string, offset + 1);
  if (
    (exec$2(leadingSurrogates, match) && !exec$2(trailingSurrogates, next)) ||
    (exec$2(trailingSurrogates, match) && !exec$2(leadingSurrogates, prev))
  ) {
    return '\\u' + numberToString(charCodeAt(match, 0), 16);
  } return match;
};

// `PropertyList` of `JSON.stringify`
// https://tc39.es/ecma262/#sec-json.stringify
var getPropertyList = function (replacer) {
  if (!isArray(replacer)) return;
  var rawLength = replacer.length;
  var propertyList = [];
  // a null prototype object is used as a set of already added keys to keep the deduplication linear
  var addedKeys = objectCreate(null);
  for (var i = 0; i < rawLength; i++) {
    var element = replacer[i];
    var key;
    if (typeof element == 'string') key = element;
    else if (typeof element == 'number' || classofRaw(element) === 'Number' || classofRaw(element) === 'String') key = toString_1(element);
    else continue;
    if (!hasOwnProperty_1(addedKeys, key)) {
      addedKeys[key] = true;
      push$2(propertyList, key);
    }
  }
  return propertyList;
};

// values with such an internal slot are unwrapped by `SerializeJSONProperty` instead of being serialized as objects
var hasInternalSlot = function (valueOf, it) {
  try {
    valueOf(it);
    return true;
  } catch (error) {
    return false;
  }
};

// the slot check is expensive, so it's performed only for the kind reported by the value itself -
// a value lying about its kind via `Symbol.toStringTag` is serialized as an ordinary object
var isBoxedPrimitive = function (it) {
  var kind = classofRaw(it);
  return (kind === 'Number' && hasInternalSlot(thisNumberValue, it))
    || (kind === 'String' && hasInternalSlot(stringValueOf, it))
    || (kind === 'Boolean' && hasInternalSlot(booleanValueOf, it))
    || (!!bigIntValueOf && kind === 'BigInt' && hasInternalSlot(bigIntValueOf, it));
};

// only objects serialized by `SerializeJSONObject` are affected by the property list
var isSerializedAsObject = function (it) {
  if (!isObject(it) || isCallable(it) || isArray(it)) return false;
  try {
    return !isBoxedPrimitive(it);
  // `classof` reads `Symbol.toStringTag`, so a proxy could throw - it has no internal slots anyway
  } catch (error) {
    return true;
  }
};

// the engine unwraps it in the same order as it would read the original property,
// so the property is read lazily and `toJSON` is called once and with the original key
var createElementHolder = function (holder, key) {
  return {
    toJSON: function () {
      var element = holder[key];
      if (isObject(element) || typeof element == 'bigint') {
        var elementToJSON = element.toJSON;
        if (isCallable(elementToJSON)) element = functionCall(elementToJSON, element, key);
      } return element;
    }
  };
};

// own keys of objects are sorted - integer-like keys are moved to the beginning,
// so such keys should be marked and restored in the serialized string
var getKeyPrefix = function (propertyList) {
  for (var i = 0, length = propertyList.length; i < length; i++) {
    if (exec$2(digits, propertyList[i])) return KEY_MARK;
  } return '';
};

// `SerializeJSONObject` iterates the property list, so the value is replaced with an object with keys in this order
var createOrderedObject = function (value, propertyList, keyPrefix) {
  // keys are not marked if the property list has no integer-like keys, so `Object.prototype`
  // with a setter, a non-writable property or `__proto__` should not intercept the assignment
  var ordered = objectCreate(null);
  for (var i = 0, length = propertyList.length; i < length; i++) {
    var key = propertyList[i];
    ordered[keyPrefix + key] = createElementHolder(value, key);
  }
  ordered[END_MARK] = null;
  return ordered;
};

// `JSON.stringify` method
// https://tc39.es/ecma262/#sec-json.stringify
// https://github.com/tc39/proposal-json-parse-with-source
if ($stringify) _export({ target: 'JSON', stat: true, arity: 3, forced: WRONG_SYMBOLS_CONVERSION || ILL_FORMED_UNICODE || !nativeRawJson }, {
  stringify: function stringify(text, replacer, space) {
    var replacerFunction = isCallable(replacer) ? replacer : undefined;
    var propertyList = replacerFunction ? undefined : getPropertyList(replacer);
    var keyPrefix = propertyList && getKeyPrefix(propertyList);
    var rawStrings = [];
    var openObjects = [];
    var parentOrdered = [];
    var currentOrdered;
    var marked = false;
    var root = true;

    var json = stringifyWithProperSymbolsConversion(text, function (key, value) {
      // some old implementations (like WebKit) could pass numbers as keys
      key = $String$4(key);

      if (propertyList) {
        if (key === END_MARK) {
          pop(openObjects);
          currentOrdered = pop(parentOrdered);
          return;
        }
        if (root) root = false;
        // the innermost reordered object already contains only keys of the property list and arrays are not
        // affected by it, the rest of objects (like objects with a fake `Symbol.toStringTag`) are filtered here
        else if (this !== currentOrdered && !isArray(this) && !includes(propertyList, key)) return;
      } else if (replacerFunction) value = functionCall(replacerFunction, this, key, value);

      if (isRawJSONValue(value)) {
        if (nativeRawJson) return value;
        marked = true;
        return RAW_MARK + (push$2(rawStrings, value.rawJSON) - 1);
      }

      if (propertyList && isSerializedAsObject(value)) {
        // reordered objects are new each time, so cycles should be detected before the engine does it
        if (includes(openObjects, value)) throw new $TypeError$6('Converting circular structure to JSON');
        var ordered = createOrderedObject(value, propertyList, keyPrefix);
        push$2(openObjects, value);
        push$2(parentOrdered, currentOrdered);
        currentOrdered = ordered;
        if (keyPrefix) marked = true;
        return ordered;
      }

      return value;
    }, space);

    if (typeof json != 'string') return json;

    if (ILL_FORMED_UNICODE) json = replace(json, surrogates, fixIllFormedJSON);

    if (!marked) return json;

    var result = '';
    var length = json.length;

    for (var i = 0; i < length; i++) {
      var chr = charAt(json, i);
      if (chr === '"') {
        var end = parseJsonString(json, ++i).end - 1;
        var string = slice$1(json, i, end);
        if (slice$1(string, 0, RAW_MARK_LENGTH) === RAW_MARK) result += rawStrings[slice$1(string, RAW_MARK_LENGTH)];
        else if (slice$1(string, 0, KEY_MARK_LENGTH) === KEY_MARK) result += '"' + slice$1(string, KEY_MARK_LENGTH) + '"';
        else result += '"' + string + '"';
        i = end;
      } else result += chr;
    }

    return result;
  }
});

// V8 ~ Chrome 38 and 39 `Object.getOwnPropertySymbols` fails on primitives
// https://bugs.chromium.org/p/v8/issues/detail?id=3443
var FORCED = !symbolConstructorDetection || fails(function () { objectGetOwnPropertySymbols.f(1); });

// `Object.getOwnPropertySymbols` method
// https://tc39.es/ecma262/#sec-object.getownpropertysymbols
_export({ target: 'Object', stat: true, forced: FORCED }, {
  getOwnPropertySymbols: function getOwnPropertySymbols(it) {
    var $getOwnPropertySymbols = objectGetOwnPropertySymbols.f;
    return $getOwnPropertySymbols ? $getOwnPropertySymbols(toObject(it)) : [];
  }
});

var NativeSymbol = globalThis_1.Symbol;
var SymbolPrototype$1 = NativeSymbol && NativeSymbol.prototype;

if (descriptors && isCallable(NativeSymbol) && (!('description' in SymbolPrototype$1) ||
  // Safari 12 bug
  NativeSymbol().description !== undefined
)) {
  var EmptyStringDescriptionStore = {};
  // wrap Symbol constructor for correct work with undefined description
  var SymbolWrapper = function Symbol() {
    var description = arguments.length < 1 || arguments[0] === undefined ? undefined : toString_1(arguments[0]);
    var result = objectIsPrototypeOf(SymbolPrototype$1, this)
      // eslint-disable-next-line sonarjs/inconsistent-function-call -- ok
      ? new NativeSymbol(description)
      // in Edge 13, String(Symbol(undefined)) === 'Symbol(undefined)'
      : description === undefined ? NativeSymbol() : NativeSymbol(description);
    if (description === '') EmptyStringDescriptionStore[result] = true;
    return result;
  };

  copyConstructorProperties(SymbolWrapper, NativeSymbol);
  // wrap Symbol.for for correct handling of empty string descriptions
  var nativeFor = SymbolWrapper['for'];
  SymbolWrapper['for'] = { 'for': function (key) {
    var stringKey = toString_1(key);
    var symbol = functionCall(nativeFor, this, stringKey);
    if (stringKey === '') EmptyStringDescriptionStore[symbol] = true;
    return symbol;
  } }['for'];
  SymbolWrapper.prototype = SymbolPrototype$1;
  SymbolPrototype$1.constructor = SymbolWrapper;

  var NATIVE_SYMBOL = String(NativeSymbol('description detection')) === 'Symbol(description detection)';
  var thisSymbolValue = functionUncurryThis(SymbolPrototype$1.valueOf);
  var symbolDescriptiveString = functionUncurryThis(SymbolPrototype$1.toString);
  var regexp = /^Symbol\((.*)\)[^)]+$/;
  var replace$1 = functionUncurryThis(''.replace);
  var stringSlice$1 = functionUncurryThis(''.slice);

  defineBuiltInAccessor(SymbolPrototype$1, 'description', {
    configurable: true,
    get: function description() {
      var symbol = thisSymbolValue(this);
      if (hasOwnProperty_1(EmptyStringDescriptionStore, symbol)) return '';
      var string = symbolDescriptiveString(symbol);
      var desc = NATIVE_SYMBOL ? stringSlice$1(string, 7, -1) : replace$1(string, regexp, '$1');
      return desc === '' ? undefined : desc;
    }
  });

  _export({ global: true, constructor: true, forced: true }, {
    Symbol: SymbolWrapper
  });
}

// `Symbol.iterator` well-known symbol
// https://tc39.es/ecma262/#sec-symbol.iterator
wellKnownSymbolDefine('iterator');

// `Symbol.toPrimitive` well-known symbol
// https://tc39.es/ecma262/#sec-symbol.toprimitive
wellKnownSymbolDefine('toPrimitive');

// `Symbol.prototype[@@toPrimitive]` method
// https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
symbolDefineToPrimitive();

var SPECIES$1 = wellKnownSymbol('species');

var arrayMethodHasSpeciesSupport = function (METHOD_NAME) {
  // We can't use this feature detection in V8 since it causes
  // deoptimization and serious performance degradation
  // https://github.com/zloirock/core-js/issues/677
  return environmentV8Version >= 51 || !fails(function () {
    var array = [];
    var constructor = array.constructor = {};
    constructor[SPECIES$1] = function () {
      return { foo: 1 };
    };
    return array[METHOD_NAME](Boolean).foo !== 1;
  });
};

var $filter = arrayIteration.filter;


var HAS_SPECIES_SUPPORT = arrayMethodHasSpeciesSupport('filter');

// `Array.prototype.filter` method
// https://tc39.es/ecma262/#sec-array.prototype.filter
// with adding support of @@species
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT }, {
  filter: function filter(callbackfn /* , thisArg */) {
    return $filter(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
  }
});

var defineProperty$3 = objectDefineProperty.f;

var UNSCOPABLES = wellKnownSymbol('unscopables');
var ArrayPrototype = Array.prototype;

// Array.prototype[@@unscopables]
// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
if (ArrayPrototype[UNSCOPABLES] === undefined) {
  defineProperty$3(ArrayPrototype, UNSCOPABLES, {
    configurable: true,
    value: objectCreate(null)
  });
}

// add a key to Array.prototype[@@unscopables]
var addToUnscopables = function (key) {
  ArrayPrototype[UNSCOPABLES][key] = true;
};

var $includes = arrayIncludes.includes;



// FF99+ bug
var BROKEN_ON_SPARSE = fails(function () {
  // eslint-disable-next-line es/no-array-prototype-includes -- detection
  return !Array(1).includes();
});

// Safari 26.4- bug
var BROKEN_ON_SPARSE_WITH_FROM_INDEX = fails(function () {
  // eslint-disable-next-line no-sparse-arrays, es/no-array-prototype-includes -- detection
  return [, 1].includes(undefined, 1);
});

// `Array.prototype.includes` method
// https://tc39.es/ecma262/#sec-array.prototype.includes
_export({ target: 'Array', proto: true, forced: BROKEN_ON_SPARSE || BROKEN_ON_SPARSE_WITH_FROM_INDEX }, {
  includes: function includes(el /* , fromIndex = 0 */) {
    return $includes(this, el, arguments.length > 1 ? arguments[1] : undefined);
  }
});

// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
addToUnscopables('includes');

var iterators = Object.create ? Object.create(null) : {};

var correctPrototypeGetter = !fails(function () {
  function F() { /* empty */ }
  F.prototype.constructor = null;
  // eslint-disable-next-line es/no-object-getprototypeof -- required for testing
  return Object.getPrototypeOf(new F()) !== F.prototype;
});

var IE_PROTO$1 = sharedKey('IE_PROTO');
var $Object$4 = Object;
var ObjectPrototype$1 = $Object$4.prototype;

// `Object.getPrototypeOf` method
// https://tc39.es/ecma262/#sec-object.getprototypeof
// eslint-disable-next-line es/no-object-getprototypeof -- safe
var objectGetPrototypeOf = correctPrototypeGetter ? $Object$4.getPrototypeOf : function (O) {
  var object = toObject(O);
  if (hasOwnProperty_1(object, IE_PROTO$1)) return object[IE_PROTO$1];
  var constructor = object.constructor;
  if (isCallable(constructor) && object instanceof constructor) {
    return constructor.prototype;
  } return object instanceof $Object$4 ? ObjectPrototype$1 : null;
};

var ITERATOR = wellKnownSymbol('iterator');
var BUGGY_SAFARI_ITERATORS = false;

// `%IteratorPrototype%` object
// https://tc39.es/ecma262/#sec-%iteratorprototype%-object
var IteratorPrototype, PrototypeOfArrayIteratorPrototype, arrayIterator;

/* eslint-disable es/no-array-prototype-keys -- safe */
if ([].keys) {
  arrayIterator = [].keys();
  // Safari 8 has buggy iterators w/o `next`
  if (!('next' in arrayIterator)) BUGGY_SAFARI_ITERATORS = true;
  else {
    PrototypeOfArrayIteratorPrototype = objectGetPrototypeOf(objectGetPrototypeOf(arrayIterator));
    if (PrototypeOfArrayIteratorPrototype !== Object.prototype) IteratorPrototype = PrototypeOfArrayIteratorPrototype;
  }
}

var NEW_ITERATOR_PROTOTYPE = !isObject(IteratorPrototype) || fails(function () {
  var test = {};
  // FF44- legacy iterators case
  return IteratorPrototype[ITERATOR].call(test) !== test;
});

if (NEW_ITERATOR_PROTOTYPE) IteratorPrototype = {};

// `%IteratorPrototype%[@@iterator]()` method
// https://tc39.es/ecma262/#sec-%iteratorprototype%-@@iterator
if (!isCallable(IteratorPrototype[ITERATOR])) {
  defineBuiltIn(IteratorPrototype, ITERATOR, function () {
    return this;
  });
}

var iteratorsCore = {
  IteratorPrototype: IteratorPrototype,
  BUGGY_SAFARI_ITERATORS: BUGGY_SAFARI_ITERATORS
};

var IteratorPrototype$1 = iteratorsCore.IteratorPrototype;





var returnThis = function () { return this; };

var iteratorCreateConstructor = function (IteratorConstructor, NAME, next, ENUMERABLE_NEXT) {
  var TO_STRING_TAG = NAME + ' Iterator';
  IteratorConstructor.prototype = objectCreate(IteratorPrototype$1, { next: createPropertyDescriptor(+!ENUMERABLE_NEXT, next) });
  setToStringTag(IteratorConstructor, TO_STRING_TAG, false);
  iterators[TO_STRING_TAG] = returnThis;
  return IteratorConstructor;
};

var functionUncurryThisAccessor = function (object, key, method) {
  try {
    // eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
    return functionUncurryThis(aCallable(Object.getOwnPropertyDescriptor(object, key)[method]));
  } catch (error) { /* empty */ }
};

var isPossiblePrototype = function (argument) {
  return isObject(argument) || argument === null;
};

var $String$5 = String;
var $TypeError$7 = TypeError;

var aPossiblePrototype = function (argument) {
  if (isPossiblePrototype(argument)) return argument;
  throw new $TypeError$7("Can't set " + $String$5(argument) + ' as a prototype');
};

/* eslint-disable no-proto -- safe */





// `Object.setPrototypeOf` method
// https://tc39.es/ecma262/#sec-object.setprototypeof
// Works with __proto__ only. Old v8 can't work with null proto objects.
// eslint-disable-next-line es/no-object-setprototypeof -- safe
var objectSetPrototypeOf = Object.setPrototypeOf || ('__proto__' in {} ? function () {
  var CORRECT_SETTER = false;
  var test = {};
  var setter;
  try {
    setter = functionUncurryThisAccessor(Object.prototype, '__proto__', 'set');
    setter(test, []);
    CORRECT_SETTER = test instanceof Array;
  } catch (error) { /* empty */ }
  return function setPrototypeOf(O, proto) {
    requireObjectCoercible(O);
    aPossiblePrototype(proto);
    if (!isObject(O)) return O;
    if (CORRECT_SETTER) setter(O, proto);
    else O.__proto__ = proto;
    return O;
  };
}() : undefined);

var PROPER_FUNCTION_NAME = functionName.PROPER;
var CONFIGURABLE_FUNCTION_NAME = functionName.CONFIGURABLE;
var IteratorPrototype$2 = iteratorsCore.IteratorPrototype;
var BUGGY_SAFARI_ITERATORS$1 = iteratorsCore.BUGGY_SAFARI_ITERATORS;
var ITERATOR$1 = wellKnownSymbol('iterator');
var KEYS = 'keys';
var VALUES = 'values';
var ENTRIES = 'entries';

var returnThis$1 = function () { return this; };

var iteratorDefine = function (Iterable, NAME, IteratorConstructor, next, DEFAULT, IS_SET, FORCED) {
  iteratorCreateConstructor(IteratorConstructor, NAME, next);

  var getIterationMethod = function (KIND) {
    if (KIND === DEFAULT && defaultIterator) return defaultIterator;
    if (!BUGGY_SAFARI_ITERATORS$1 && KIND && KIND in IterablePrototype) return IterablePrototype[KIND];

    switch (KIND) {
      case KEYS: return function keys() { return new IteratorConstructor(this, KIND); };
      case VALUES: return function values() { return new IteratorConstructor(this, KIND); };
      case ENTRIES: return function entries() { return new IteratorConstructor(this, KIND); };
    }

    return function () { return new IteratorConstructor(this); };
  };

  var TO_STRING_TAG = NAME + ' Iterator';
  var INCORRECT_VALUES_NAME = false;
  var IterablePrototype = Iterable.prototype;
  var nativeIterator = IterablePrototype[ITERATOR$1]
    || IterablePrototype['@@iterator']
    || DEFAULT && IterablePrototype[DEFAULT];
  var defaultIterator = !BUGGY_SAFARI_ITERATORS$1 && nativeIterator || getIterationMethod(DEFAULT);
  var anyNativeIterator = NAME === 'Array' ? IterablePrototype.entries || nativeIterator : nativeIterator;
  var CurrentIteratorPrototype, methods, KEY;

  // fix native
  if (anyNativeIterator) {
    CurrentIteratorPrototype = objectGetPrototypeOf(anyNativeIterator.call(new Iterable()));
    if (CurrentIteratorPrototype !== Object.prototype && CurrentIteratorPrototype.next) {
      if ( objectGetPrototypeOf(CurrentIteratorPrototype) !== IteratorPrototype$2) {
        if (objectSetPrototypeOf) {
          objectSetPrototypeOf(CurrentIteratorPrototype, IteratorPrototype$2);
        } else if (!isCallable(CurrentIteratorPrototype[ITERATOR$1])) {
          defineBuiltIn(CurrentIteratorPrototype, ITERATOR$1, returnThis$1);
        }
      }
      // Set @@toStringTag to native iterators
      setToStringTag(CurrentIteratorPrototype, TO_STRING_TAG, true);
    }
  }

  // fix Array.prototype.{ values, @@iterator }.name in V8 / FF
  if (PROPER_FUNCTION_NAME && DEFAULT === VALUES && nativeIterator && nativeIterator.name !== VALUES) {
    if ( CONFIGURABLE_FUNCTION_NAME) {
      createNonEnumerableProperty(IterablePrototype, 'name', VALUES);
    } else {
      INCORRECT_VALUES_NAME = true;
      defaultIterator = function values() { return functionCall(nativeIterator, this); };
    }
  }

  // export additional methods
  if (DEFAULT) {
    methods = {
      values: getIterationMethod(VALUES),
      keys: IS_SET ? defaultIterator : getIterationMethod(KEYS),
      entries: getIterationMethod(ENTRIES)
    };
    if (FORCED) for (KEY in methods) {
      if (BUGGY_SAFARI_ITERATORS$1 || INCORRECT_VALUES_NAME || !(KEY in IterablePrototype)) {
        defineBuiltIn(IterablePrototype, KEY, methods[KEY]);
      }
    } else _export({ target: NAME, proto: true, forced: BUGGY_SAFARI_ITERATORS$1 || INCORRECT_VALUES_NAME }, methods);
  }

  // define iterator
  if ( IterablePrototype[ITERATOR$1] !== defaultIterator) {
    defineBuiltIn(IterablePrototype, ITERATOR$1, defaultIterator, { name: DEFAULT });
  }
  iterators[NAME] = defaultIterator;

  return methods;
};

// `CreateIterResultObject` abstract operation
// https://tc39.es/ecma262/#sec-createiterresultobject
var createIterResultObject = function (value, done) {
  return { value: value, done: done };
};

var defineProperty$4 = objectDefineProperty.f;





var ARRAY_ITERATOR = 'Array Iterator';
var setInternalState$1 = internalState.set;
var getInternalState$2 = internalState.getterFor(ARRAY_ITERATOR);

// `Array.prototype.entries` method
// https://tc39.es/ecma262/#sec-array.prototype.entries
// `Array.prototype.keys` method
// https://tc39.es/ecma262/#sec-array.prototype.keys
// `Array.prototype.values` method
// https://tc39.es/ecma262/#sec-array.prototype.values
// `Array.prototype[@@iterator]` method
// https://tc39.es/ecma262/#sec-array.prototype-@@iterator
// `CreateArrayIterator` internal method
// https://tc39.es/ecma262/#sec-createarrayiterator
var es_array_iterator = iteratorDefine(Array, 'Array', function (iterated, kind) {
  setInternalState$1(this, {
    type: ARRAY_ITERATOR,
    target: toIndexedObject(iterated), // target
    index: 0,                          // next index
    kind: kind                         // kind
  });
// `%ArrayIteratorPrototype%.next` method
// https://tc39.es/ecma262/#sec-%arrayiteratorprototype%.next
}, function () {
  var state = getInternalState$2(this);
  var target = state.target;
  var index = state.index++;
  if (!target || index >= target.length) {
    state.target = null;
    return createIterResultObject(undefined, true);
  }
  switch (state.kind) {
    case 'keys': return createIterResultObject(index, false);
    case 'values': return createIterResultObject(target[index], false);
  } return createIterResultObject([index, target[index]], false);
}, 'values');

// argumentsList[@@iterator] is %ArrayProto_values%
// https://tc39.es/ecma262/#sec-createunmappedargumentsobject
// https://tc39.es/ecma262/#sec-createmappedargumentsobject
var values = iterators.Arguments = iterators.Array;

// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
addToUnscopables('keys');
addToUnscopables('values');
addToUnscopables('entries');

// V8 ~ Chrome 45- bug
if ( descriptors && values.name !== 'values') try {
  defineProperty$4(values, 'name', { value: 'values' });
} catch (error) { /* empty */ }

var $TypeError$8 = TypeError;

// `Date.prototype[@@toPrimitive](hint)` method implementation
// https://tc39.es/ecma262/#sec-date.prototype-@@toprimitive
var dateToPrimitive = function (hint) {
  anObject(this);
  if (hint === 'string' || hint === 'default') hint = 'string';
  else if (hint !== 'number') throw new $TypeError$8('Incorrect hint');
  return ordinaryToPrimitive(this, hint);
};

var TO_PRIMITIVE$1 = wellKnownSymbol('toPrimitive');
var DatePrototype = Date.prototype;

// `Date.prototype[@@toPrimitive]` method
// https://tc39.es/ecma262/#sec-date.prototype-@@toprimitive
if (!hasOwnProperty_1(DatePrototype, TO_PRIMITIVE$1)) {
  defineBuiltIn(DatePrototype, TO_PRIMITIVE$1, dateToPrimitive);
}

// makes subclassing work correct for wrapped built-ins
var inheritIfRequired = function ($this, dummy, Wrapper) {
  var NewTarget, NewTargetPrototype;
  if (
    // it can work only with native `setPrototypeOf`
    objectSetPrototypeOf &&
    // we haven't completely correct pre-ES6 way for getting `new.target`, so use this
    isCallable(NewTarget = dummy.constructor) &&
    NewTarget !== Wrapper &&
    isObject(NewTargetPrototype = NewTarget.prototype) &&
    NewTargetPrototype !== Wrapper.prototype
  ) objectSetPrototypeOf($this, NewTargetPrototype);
  return $this;
};

// a string of all valid unicode whitespaces
var whitespaces = '\u0009\u000A\u000B\u000C\u000D\u0020\u00A0\u1680\u2000\u2001\u2002' +
  '\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200A\u202F\u205F\u3000\u2028\u2029\uFEFF';

var replace$2 = functionUncurryThis(''.replace);
var ltrim = RegExp('^[' + whitespaces + ']+');
var rtrim = RegExp('(^|[^' + whitespaces + '])[' + whitespaces + ']+$');

// `String.prototype.{ trim, trimStart, trimEnd, trimLeft, trimRight }` methods implementation
var createMethod$2 = function (TYPE) {
  return function ($this) {
    var string = toString_1(requireObjectCoercible($this));
    if (TYPE & 1) string = replace$2(string, ltrim, '');
    if (TYPE & 2) string = replace$2(string, rtrim, '$1');
    return string;
  };
};

var stringTrim = {
  // `String.prototype.{ trimLeft, trimStart }` methods
  // https://tc39.es/ecma262/#sec-string.prototype.trimstart
  start: createMethod$2(1),
  // `String.prototype.{ trimRight, trimEnd }` methods
  // https://tc39.es/ecma262/#sec-string.prototype.trimend
  end: createMethod$2(2),
  // `String.prototype.trim` method
  // https://tc39.es/ecma262/#sec-string.prototype.trim
  trim: createMethod$2(3)
};

var getOwnPropertyNames = objectGetOwnPropertyNames.f;
var getOwnPropertyDescriptor$2 = objectGetOwnPropertyDescriptor.f;
var defineProperty$5 = objectDefineProperty.f;

var trim = stringTrim.trim;

var NUMBER = 'Number';
var NativeNumber = globalThis_1[NUMBER];
var PureNumberNamespace = path[NUMBER];
var NumberPrototype = NativeNumber.prototype;
var TypeError$3 = globalThis_1.TypeError;
var stringSlice$2 = functionUncurryThis(''.slice);
var charCodeAt$1 = functionUncurryThis(''.charCodeAt);

// `ToNumeric` abstract operation
// https://tc39.es/ecma262/#sec-tonumeric
var toNumeric = function (value) {
  var primValue = toPrimitive(value, 'number');
  return typeof primValue == 'bigint' ? primValue : toNumber(primValue);
};

// `ToNumber` abstract operation
// https://tc39.es/ecma262/#sec-tonumber
var toNumber = function (argument) {
  var it = toPrimitive(argument, 'number');
  var first, third, radix, maxCode, digits, length, index, code;
  if (isSymbol(it)) throw new TypeError$3('Cannot convert a Symbol value to a number');
  if (typeof it == 'string' && it.length > 2) {
    it = trim(it);
    first = charCodeAt$1(it, 0);
    if (first === 43 || first === 45) {
      third = charCodeAt$1(it, 2);
      if (third === 88 || third === 120) return NaN; // Number('+0x1') should be NaN, old V8 fix
    } else if (first === 48) {
      switch (charCodeAt$1(it, 1)) {
        // fast equal of /^0b[01]+$/i
        case 66:
        case 98:
          radix = 2;
          maxCode = 49;
          break;
        // fast equal of /^0o[0-7]+$/i
        case 79:
        case 111:
          radix = 8;
          maxCode = 55;
          break;
        default:
          return +it;
      }
      digits = stringSlice$2(it, 2);
      length = digits.length;
      for (index = 0; index < length; index++) {
        code = charCodeAt$1(digits, index);
        // parseInt parses a string to a first unavailable symbol
        // but ToNumber should return NaN if a string contains unavailable symbols
        if (code < 48 || code > maxCode) return NaN;
      } return parseInt(digits, radix);
    }
  } return +it;
};

var FORCED$1 = isForced_1(NUMBER, !NativeNumber(' 0o1') || !NativeNumber('0b1') || NativeNumber('+0x1'));

var calledWithNew = function (dummy) {
  // includes check on 1..constructor(foo) case
  return objectIsPrototypeOf(NumberPrototype, dummy) && fails(function () { thisNumberValue(dummy); });
};

// `Number` constructor
// https://tc39.es/ecma262/#sec-number-constructor
var NumberWrapper = function Number(value) {
  var n = arguments.length < 1 ? 0 : NativeNumber(toNumeric(value));
  return calledWithNew(this) ? inheritIfRequired(Object(n), this, NumberWrapper) : n;
};

NumberWrapper.prototype = NumberPrototype;
if (FORCED$1 && !isPure) NumberPrototype.constructor = NumberWrapper;

_export({ global: true, constructor: true, wrap: true, forced: FORCED$1 }, {
  Number: NumberWrapper
});

// Use `internal/copy-constructor-properties` helper in `core-js@4`
var copyConstructorProperties$1 = function (target, source) {
  for (var keys = descriptors ? getOwnPropertyNames(source) : (
    // ES3:
    'MAX_VALUE,MIN_VALUE,NaN,NEGATIVE_INFINITY,POSITIVE_INFINITY,' +
    // ES2015 (in case, if modules with ES2015 Number statics required before):
    'EPSILON,MAX_SAFE_INTEGER,MIN_SAFE_INTEGER,isFinite,isInteger,isNaN,isSafeInteger,parseFloat,parseInt,' +
    // ESNext
    'fromString,range'
  ).split(','), j = 0, key; keys.length > j; j++) {
    if (hasOwnProperty_1(source, key = keys[j]) && !hasOwnProperty_1(target, key)) {
      defineProperty$5(target, key, getOwnPropertyDescriptor$2(source, key));
    }
  }
};
if (FORCED$1 || isPure) copyConstructorProperties$1(path[NUMBER], NativeNumber);

var nativeGetOwnPropertyDescriptor$1 = objectGetOwnPropertyDescriptor.f;


var FORCED$2 = !descriptors || fails(function () { nativeGetOwnPropertyDescriptor$1(1); });

// `Object.getOwnPropertyDescriptor` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptor
_export({ target: 'Object', stat: true, forced: FORCED$2, sham: !descriptors }, {
  getOwnPropertyDescriptor: function getOwnPropertyDescriptor(it, key) {
    return nativeGetOwnPropertyDescriptor$1(toIndexedObject(it), key);
  }
});

// `Object.getOwnPropertyDescriptors` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptors
_export({ target: 'Object', stat: true, sham: !descriptors }, {
  getOwnPropertyDescriptors: function getOwnPropertyDescriptors(object) {
    var O = toIndexedObject(object);
    var getOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
    var keys = ownKeys(O);
    var result = {};
    var index = 0;
    var key, descriptor;
    while (keys.length > index) {
      descriptor = getOwnPropertyDescriptor(O, key = keys[index++]);
      if (descriptor !== undefined) createProperty(result, key, descriptor);
    }
    return result;
  }
});

var FAILS_ON_PRIMITIVES = fails(function () { objectKeys(1); });

// `Object.keys` method
// https://tc39.es/ecma262/#sec-object.keys
_export({ target: 'Object', stat: true, forced: FAILS_ON_PRIMITIVES }, {
  keys: function keys(it) {
    return objectKeys(toObject(it));
  }
});

// `Object.prototype.toString` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.tostring
var objectToString = toStringTagSupport ? {}.toString : function toString() {
  return '[object ' + classof(this) + ']';
};

// `Object.prototype.toString` method
// https://tc39.es/ecma262/#sec-object.prototype.tostring
if (!toStringTagSupport) {
  defineBuiltIn(Object.prototype, 'toString', objectToString, { unsafe: true });
}

var MATCH = wellKnownSymbol('match');

// `IsRegExp` abstract operation
// https://tc39.es/ecma262/#sec-isregexp
var isRegexp = function (it) {
  var isRegExp;
  return isObject(it) && ((isRegExp = it[MATCH]) !== undefined ? !!isRegExp : classofRaw(it) === 'RegExp');
};

var $TypeError$9 = TypeError;

var notARegexp = function (it) {
  if (isRegexp(it)) {
    throw new $TypeError$9("The method doesn't accept regular expressions");
  } return it;
};

var MATCH$1 = wellKnownSymbol('match');

var correctIsRegexpLogic = function (METHOD_NAME) {
  var regexp = /./;
  try {
    '/./'[METHOD_NAME](regexp);
  } catch (error1) {
    try {
      regexp[MATCH$1] = false;
      return '/./'[METHOD_NAME](regexp);
    } catch (error2) { /* empty */ }
  } return false;
};

var stringIndexOf = functionUncurryThis(''.indexOf);

// `String.prototype.includes` method
// https://tc39.es/ecma262/#sec-string.prototype.includes
_export({ target: 'String', proto: true, forced: !correctIsRegexpLogic('includes') }, {
  includes: function includes(searchString /* , position = 0 */) {
    return !!~stringIndexOf(
      toString_1(requireObjectCoercible(this)),
      toString_1(notARegexp(searchString)),
      arguments.length > 1 ? arguments[1] : undefined
    );
  }
});

var charAt$1 = functionUncurryThis(''.charAt);
var charCodeAt$2 = functionUncurryThis(''.charCodeAt);
var stringSlice$3 = functionUncurryThis(''.slice);

var createMethod$3 = function (CONVERT_TO_STRING) {
  return function ($this, pos) {
    var S = toString_1(requireObjectCoercible($this));
    var position = toIntegerOrInfinity(pos);
    var size = S.length;
    var first, second;
    if (position < 0 || position >= size) return CONVERT_TO_STRING ? '' : undefined;
    first = charCodeAt$2(S, position);
    return first < 0xD800 || first > 0xDBFF || position + 1 === size
      || (second = charCodeAt$2(S, position + 1)) < 0xDC00 || second > 0xDFFF
        ? CONVERT_TO_STRING
          ? charAt$1(S, position)
          : first
        : CONVERT_TO_STRING
          ? stringSlice$3(S, position, position + 2)
          : (first - 0xD800 << 10) + (second - 0xDC00) + 0x10000;
  };
};

var stringMultibyte = {
  // `String.prototype.codePointAt` method
  // https://tc39.es/ecma262/#sec-string.prototype.codepointat
  codeAt: createMethod$3(false),
  // `String.prototype.at` method
  // https://github.com/mathiasbynens/String.prototype.at
  charAt: createMethod$3(true)
};

var charAt$2 = stringMultibyte.charAt;





var STRING_ITERATOR = 'String Iterator';
var setInternalState$2 = internalState.set;
var getInternalState$3 = internalState.getterFor(STRING_ITERATOR);

// `String.prototype[@@iterator]` method
// https://tc39.es/ecma262/#sec-string.prototype-@@iterator
iteratorDefine(String, 'String', function (iterated) {
  setInternalState$2(this, {
    type: STRING_ITERATOR,
    string: toString_1(iterated),
    index: 0
  });
// `%StringIteratorPrototype%.next` method
// https://tc39.es/ecma262/#sec-%stringiteratorprototype%.next
}, function next() {
  var state = getInternalState$3(this);
  var string = state.string;
  var index = state.index;
  var point;
  if (index >= string.length) return createIterResultObject(undefined, true);
  point = charAt$2(string, index);
  state.index += point.length;
  return createIterResultObject(point, false);
});

// iterable DOM collections
// flag - `iterable` interface - 'entries', 'keys', 'values', 'forEach' methods
var domIterables = {
  CSSRuleList: 0,
  CSSStyleDeclaration: 0,
  CSSValueList: 0,
  ClientRectList: 0,
  DOMRectList: 0,
  DOMStringList: 0,
  DOMTokenList: 1,
  DataTransferItemList: 0,
  FileList: 0,
  HTMLAllCollection: 0,
  HTMLCollection: 0,
  HTMLFormElement: 0,
  HTMLSelectElement: 0,
  MediaList: 0,
  MimeTypeArray: 0,
  NamedNodeMap: 0,
  NodeList: 1,
  PaintRequestList: 0,
  Plugin: 0,
  PluginArray: 0,
  SVGLengthList: 0,
  SVGNumberList: 0,
  SVGPathSegList: 0,
  SVGPointList: 0,
  SVGStringList: 0,
  SVGTransformList: 0,
  SourceBufferList: 0,
  StyleSheetList: 0,
  TextTrackCueList: 0,
  TextTrackList: 0,
  TouchList: 0
};

// in old WebKit versions, `element.classList` is not an instance of global `DOMTokenList`


var classList = documentCreateElement('span').classList;
var DOMTokenListPrototype = classList && classList.constructor && classList.constructor.prototype;

var domTokenListPrototype = DOMTokenListPrototype === Object.prototype ? undefined : DOMTokenListPrototype;

var arrayMethodIsStrict = function (METHOD_NAME, argument) {
  var method = [][METHOD_NAME];
  return !!method && fails(function () {
    // eslint-disable-next-line no-useless-call -- required for testing
    method.call(null, argument || function () { return 1; }, 1);
  });
};

var $forEach$1 = arrayIteration.forEach;


var STRICT_METHOD = arrayMethodIsStrict('forEach');

// `Array.prototype.forEach` method implementation
// https://tc39.es/ecma262/#sec-array.prototype.foreach
var arrayForEach = !STRICT_METHOD ? function forEach(callbackfn /* , thisArg */) {
  return $forEach$1(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
// eslint-disable-next-line es/no-array-prototype-foreach -- safe
} : [].forEach;

var handlePrototype = function (CollectionPrototype) {
  // some Chrome versions have non-configurable methods on DOMTokenList
  if (CollectionPrototype && CollectionPrototype.forEach !== arrayForEach) try {
    createNonEnumerableProperty(CollectionPrototype, 'forEach', arrayForEach);
  } catch (error) {
    CollectionPrototype.forEach = arrayForEach;
  }
};

for (var COLLECTION_NAME in domIterables) {
  if (domIterables[COLLECTION_NAME]) {
    handlePrototype(globalThis_1[COLLECTION_NAME] && globalThis_1[COLLECTION_NAME].prototype);
  }
}

handlePrototype(domTokenListPrototype);

var ITERATOR$2 = wellKnownSymbol('iterator');
var ArrayValues = es_array_iterator.values;

var handlePrototype$1 = function (CollectionPrototype, COLLECTION_NAME) {
  if (CollectionPrototype) {
    // some Chrome versions have non-configurable methods on DOMTokenList
    if (CollectionPrototype[ITERATOR$2] !== ArrayValues) try {
      createNonEnumerableProperty(CollectionPrototype, ITERATOR$2, ArrayValues);
    } catch (error) {
      CollectionPrototype[ITERATOR$2] = ArrayValues;
    }
    setToStringTag(CollectionPrototype, COLLECTION_NAME, true);
    if (domIterables[COLLECTION_NAME]) for (var METHOD_NAME in es_array_iterator) {
      // some Chrome versions have non-configurable methods on DOMTokenList
      if (CollectionPrototype[METHOD_NAME] !== es_array_iterator[METHOD_NAME]) try {
        createNonEnumerableProperty(CollectionPrototype, METHOD_NAME, es_array_iterator[METHOD_NAME]);
      } catch (error) {
        CollectionPrototype[METHOD_NAME] = es_array_iterator[METHOD_NAME];
      }
    }
  }
};

for (var COLLECTION_NAME$1 in domIterables) {
  handlePrototype$1(globalThis_1[COLLECTION_NAME$1] && globalThis_1[COLLECTION_NAME$1].prototype, COLLECTION_NAME$1);
}

handlePrototype$1(domTokenListPrototype, 'DOMTokenList');

(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["largeSidebar"],{

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js":(
/*!********************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js ***!
  \********************************************************************************************************************************************************************************/
/*! exports provided: default */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_common_footerVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var vuex__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! vuex */"./node_modules/vuex/dist/vuex.esm.js");
function _typeof(o){"@babel/helpers - typeof";return _typeof="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(o){return typeof o;}:function(o){return o&&"function"==typeof Symbol&&o.constructor===Symbol&&o!==Symbol.prototype?"symbol":typeof o;},_typeof(o);}
function ownKeys(e,r){var t=Object.keys(e);if(Object.getOwnPropertySymbols){var o=Object.getOwnPropertySymbols(e);r&&(o=o.filter(function(r){return Object.getOwnPropertyDescriptor(e,r).enumerable;})),t.push.apply(t,o);}return t;}
function _objectSpread(e){for(var r=1;r<arguments.length;r++){var t=null!=arguments[r]?arguments[r]:{};r%2?ownKeys(Object(t),!0).forEach(function(r){_defineProperty(e,r,t[r]);}):Object.getOwnPropertyDescriptors?Object.defineProperties(e,Object.getOwnPropertyDescriptors(t)):ownKeys(Object(t)).forEach(function(r){Object.defineProperty(e,r,Object.getOwnPropertyDescriptor(t,r));});}return e;}
function _defineProperty(e,r,t){return (r=_toPropertyKey(r))in e?Object.defineProperty(e,r,{value:t,enumerable:!0,configurable:!0,writable:!0}):e[r]=t,e;}
function _toPropertyKey(t){var i=_toPrimitive(t,"string");return "symbol"==_typeof(i)?i:i+"";}
function _toPrimitive(t,r){if("object"!=_typeof(t)||!t)return t;var e=t[Symbol.toPrimitive];if(void 0!==e){var i=e.call(t,r||"default");if("object"!=_typeof(i))return i;throw new TypeError("@@toPrimitive must return a primitive value.");}return ("string"===r?String:Number)(t);}

/* harmony default export */__webpack_exports__["default"]={
data:function data(){
return {};
},
computed:_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_0__["mapGetters"])(["currentUser"])),
methods:{}
};

/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js":(
/*!***************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js ***!
  \***************************************************************************************************************************************************************************************/
/*! exports provided: default */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_SidebarVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _TopNav__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./TopNav */"./resources/src/containers/layouts/largeSidebar/TopNav.vue");
/* harmony import */var mobile_device_detect__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! mobile-device-detect */"./node_modules/mobile-device-detect/dist/index.js");
/* harmony import */var vuex__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! vuex */"./node_modules/vuex/dist/vuex.esm.js");
function _typeof(o){"@babel/helpers - typeof";return _typeof="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(o){return typeof o;}:function(o){return o&&"function"==typeof Symbol&&o.constructor===Symbol&&o!==Symbol.prototype?"symbol":typeof o;},_typeof(o);}
function ownKeys(e,r){var t=Object.keys(e);if(Object.getOwnPropertySymbols){var o=Object.getOwnPropertySymbols(e);r&&(o=o.filter(function(r){return Object.getOwnPropertyDescriptor(e,r).enumerable;})),t.push.apply(t,o);}return t;}
function _objectSpread(e){for(var r=1;r<arguments.length;r++){var t=null!=arguments[r]?arguments[r]:{};r%2?ownKeys(Object(t),!0).forEach(function(r){_defineProperty(e,r,t[r]);}):Object.getOwnPropertyDescriptors?Object.defineProperties(e,Object.getOwnPropertyDescriptors(t)):ownKeys(Object(t)).forEach(function(r){Object.defineProperty(e,r,Object.getOwnPropertyDescriptor(t,r));});}return e;}
function _defineProperty(e,r,t){return (r=_toPropertyKey(r))in e?Object.defineProperty(e,r,{value:t,enumerable:!0,configurable:!0,writable:!0}):e[r]=t,e;}
function _toPropertyKey(t){var i=_toPrimitive(t,"string");return "symbol"==_typeof(i)?i:i+"";}
function _toPrimitive(t,r){if("object"!=_typeof(t)||!t)return t;var e=t[Symbol.toPrimitive];if(void 0!==e){var i=e.call(t,r||"default");if("object"!=_typeof(i))return i;throw new TypeError("@@toPrimitive must return a primitive value.");}return ("string"===r?String:Number)(t);}



/* harmony default export */__webpack_exports__["default"]={
components:{
Topnav:_TopNav__WEBPACK_IMPORTED_MODULE_0__["default"]
},
data:function data(){
return {
isDisplay:true,
isMenuOver:false,
isStyle:true,
selectedParentMenu:"",
isMobile:mobile_device_detect__WEBPACK_IMPORTED_MODULE_1__["isMobile"]
};
},
mounted:function mounted(){
this.toggleSelectedParentMenu();
window.addEventListener("resize",this.handleWindowResize);
document.addEventListener("click",this.returnSelectedParentMenu);
this.handleWindowResize();
},
beforeDestroy:function beforeDestroy(){
document.removeEventListener("click",this.returnSelectedParentMenu);
window.removeEventListener("resize",this.handleWindowResize);
},
computed:_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapGetters"])(["getSideBarToggleProperties","currentUserPermissions","currentUser"])),{},{
canManageCashierDiscrepancies:function canManageCashierDiscrepancies(){
var permissions=this.currentUserPermissions||[];
return permissions.includes("cashier_discrepancies_admin");
},
canManageEmployeeWages:function canManageEmployeeWages(){
var permissions=this.currentUserPermissions||[];
return permissions.includes("employee_wages_admin");
}
}),
methods:_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapActions"])(["changeSecondarySidebarProperties","changeSecondarySidebarPropertiesViaMenuItem","changeSecondarySidebarPropertiesViaOverlay","changeSidebarProperties"])),{},{
handleWindowResize:function handleWindowResize(){
if(window.innerWidth<=1200){
if(this.getSideBarToggleProperties.isSideNavOpen){
this.changeSidebarProperties();
}
if(this.getSideBarToggleProperties.isSecondarySideNavOpen){
this.changeSecondarySidebarProperties();
}
}else {
if(!this.getSideBarToggleProperties.isSideNavOpen){
this.changeSidebarProperties();
}
}
},
toggleSelectedParentMenu:function toggleSelectedParentMenu(){
var currentParentUrl=this.$route.path.split("/").filter(function(x){
return x!=="";
})[1];
if(currentParentUrl!==undefined||currentParentUrl!==null){
this.selectedParentMenu=currentParentUrl.toLowerCase();
}else {
this.selectedParentMenu="dashboard";
}
},
toggleSubMenu:function toggleSubMenu(e){
var hasSubmenu=e.target.dataset.submenu;
var parent=e.target.dataset.item;
if(hasSubmenu){
this.selectedParentMenu=parent;
this.changeSecondarySidebarPropertiesViaMenuItem(true);
}else {
this.selectedParentMenu=parent;
this.changeSecondarySidebarPropertiesViaMenuItem(false);
}
},
removeOverlay:function removeOverlay(){
this.changeSecondarySidebarPropertiesViaOverlay();
if(window.innerWidth<=1200){
this.changeSidebarProperties();
}
this.toggleSelectedParentMenu();
},
returnSelectedParentMenu:function returnSelectedParentMenu(){
if(!this.isMenuOver){
this.toggleSelectedParentMenu();
}
},
toggleSidebarDropdwon:function toggleSidebarDropdwon(event){
var dropdownMenus=this.$el.querySelectorAll(".dropdown-sidemenu.open");
event.currentTarget.classList.toggle("open");
dropdownMenus.forEach(function(dropdown){
dropdown.classList.remove("open");
});
}
})
};

/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js":(
/*!**************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js ***!
  \**************************************************************************************************************************************************************************************/
/*! exports provided: default */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_TopNavVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _utils__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./../../../utils */"./resources/src/utils/index.js");
/* harmony import */var mobile_device_detect__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! mobile-device-detect */"./node_modules/mobile-device-detect/dist/index.js");
/* harmony import */var vuex__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! vuex */"./node_modules/vuex/dist/vuex.esm.js");
/* harmony import */var vue_clickaway__WEBPACK_IMPORTED_MODULE_3__=__webpack_require__(/*! vue-clickaway */"./node_modules/vue-clickaway/dist/vue-clickaway.common.js");
/* harmony import */var vue_flag_icon__WEBPACK_IMPORTED_MODULE_4__=__webpack_require__(/*! vue-flag-icon */"./node_modules/vue-flag-icon/index.js");
function _typeof(o){"@babel/helpers - typeof";return _typeof="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(o){return typeof o;}:function(o){return o&&"function"==typeof Symbol&&o.constructor===Symbol&&o!==Symbol.prototype?"symbol":typeof o;},_typeof(o);}
function ownKeys(e,r){var t=Object.keys(e);if(Object.getOwnPropertySymbols){var o=Object.getOwnPropertySymbols(e);r&&(o=o.filter(function(r){return Object.getOwnPropertyDescriptor(e,r).enumerable;})),t.push.apply(t,o);}return t;}
function _objectSpread(e){for(var r=1;r<arguments.length;r++){var t=null!=arguments[r]?arguments[r]:{};r%2?ownKeys(Object(t),!0).forEach(function(r){_defineProperty(e,r,t[r]);}):Object.getOwnPropertyDescriptors?Object.defineProperties(e,Object.getOwnPropertyDescriptors(t)):ownKeys(Object(t)).forEach(function(r){Object.defineProperty(e,r,Object.getOwnPropertyDescriptor(t,r));});}return e;}
function _defineProperty(e,r,t){return (r=_toPropertyKey(r))in e?Object.defineProperty(e,r,{value:t,enumerable:!0,configurable:!0,writable:!0}):e[r]=t,e;}
function _toPropertyKey(t){var i=_toPrimitive(t,"string");return "symbol"==_typeof(i)?i:i+"";}
function _toPrimitive(t,r){if("object"!=_typeof(t)||!t)return t;var e=t[Symbol.toPrimitive];if(void 0!==e){var i=e.call(t,r||"default");if("object"!=_typeof(i))return i;throw new TypeError("@@toPrimitive must return a primitive value.");}return ("string"===r?String:Number)(t);}

// import Sidebar from "./Sidebar";



// import { setTimeout } from 'timers';

/* harmony default export */__webpack_exports__["default"]={
mixins:[vue_clickaway__WEBPACK_IMPORTED_MODULE_3__["mixin"]],
components:{
FlagIcon:vue_flag_icon__WEBPACK_IMPORTED_MODULE_4__["default"]
},
data:function data(){
return {
langs:["en","fr","ar","de","es","it","Ind","thai","tr_ch","sm_ch","tur","ru","hn","vn"],
isDisplay:true,
isStyle:true,
isSearchOpen:false,
isMouseOnMegaMenu:true,
isMegaMenuOpen:false,
is_Load:false
// alerts:0,
};
},
computed:_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapGetters"])(["currentUser","getSideBarToggleProperties","currentUserPermissions","notifs_alert"])),{},{
currentUserAvatar:function currentUserAvatar(){
return "/images/27428942tajmahallogo.png";
}
}),
methods:_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapActions"])(["changeSecondarySidebarProperties","changeSidebarProperties","changeThemeMode","logout"])),{},_defineProperty(_defineProperty(_defineProperty(_defineProperty(_defineProperty({
logoutUser:function logoutUser(){
this.$store.dispatch("logout");
},
useDefaultAvatar:function useDefaultAvatar(event){
event.target.src="/images/27428942tajmahallogo.png";
},
SetLocal:function SetLocal(locale){
this.$i18n.locale=locale;
this.$store.dispatch("language/setLanguage",locale);
Fire.$emit("ChangeLanguage");
},
handleFullScreen:function handleFullScreen(){
_utils__WEBPACK_IMPORTED_MODULE_0__["default"].toggleFullScreen();
}
},"logoutUser",function logoutUser(){
this.logout();
}),"closeMegaMenu",function closeMegaMenu(){
this.isMegaMenuOpen=false;
}),"toggleMegaMenu",function toggleMegaMenu(){
this.isMegaMenuOpen=!this.isMegaMenuOpen;
}),"toggleSearch",function toggleSearch(){
this.isSearchOpen=!this.isSearchOpen;
}),"sideBarToggle",function sideBarToggle(el){
if(this.getSideBarToggleProperties.isSideNavOpen&&this.getSideBarToggleProperties.isSecondarySideNavOpen&&mobile_device_detect__WEBPACK_IMPORTED_MODULE_1__["isMobile"]){
this.changeSidebarProperties();
this.changeSecondarySidebarProperties();
}else if(this.getSideBarToggleProperties.isSideNavOpen&&this.getSideBarToggleProperties.isSecondarySideNavOpen){
this.changeSecondarySidebarProperties();
}else if(this.getSideBarToggleProperties.isSideNavOpen){
this.changeSidebarProperties();
}else if(!this.getSideBarToggleProperties.isSideNavOpen&&!this.getSideBarToggleProperties.isSecondarySideNavOpen){
this.changeSidebarProperties();
}
}))
};

/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js":(
/*!*************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js ***!
  \*************************************************************************************************************************************************************************************/
/*! exports provided: default */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_indexVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _Sidebar__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./Sidebar */"./resources/src/containers/layouts/largeSidebar/Sidebar.vue");
/* harmony import */var _TopNav__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./TopNav */"./resources/src/containers/layouts/largeSidebar/TopNav.vue");
/* harmony import */var _common_footer__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../common/footer */"./resources/src/containers/layouts/common/footer.vue");
/* harmony import */var vuex__WEBPACK_IMPORTED_MODULE_3__=__webpack_require__(/*! vuex */"./node_modules/vuex/dist/vuex.esm.js");
function _typeof(o){"@babel/helpers - typeof";return _typeof="function"==typeof Symbol&&"symbol"==typeof Symbol.iterator?function(o){return typeof o;}:function(o){return o&&"function"==typeof Symbol&&o.constructor===Symbol&&o!==Symbol.prototype?"symbol":typeof o;},_typeof(o);}
function ownKeys(e,r){var t=Object.keys(e);if(Object.getOwnPropertySymbols){var o=Object.getOwnPropertySymbols(e);r&&(o=o.filter(function(r){return Object.getOwnPropertyDescriptor(e,r).enumerable;})),t.push.apply(t,o);}return t;}
function _objectSpread(e){for(var r=1;r<arguments.length;r++){var t=null!=arguments[r]?arguments[r]:{};r%2?ownKeys(Object(t),!0).forEach(function(r){_defineProperty(e,r,t[r]);}):Object.getOwnPropertyDescriptors?Object.defineProperties(e,Object.getOwnPropertyDescriptors(t)):ownKeys(Object(t)).forEach(function(r){Object.defineProperty(e,r,Object.getOwnPropertyDescriptor(t,r));});}return e;}
function _defineProperty(e,r,t){return (r=_toPropertyKey(r))in e?Object.defineProperty(e,r,{value:t,enumerable:!0,configurable:!0,writable:!0}):e[r]=t,e;}
function _toPropertyKey(t){var i=_toPrimitive(t,"string");return "symbol"==_typeof(i)?i:i+"";}
function _toPrimitive(t,r){if("object"!=_typeof(t)||!t)return t;var e=t[Symbol.toPrimitive];if(void 0!==e){var i=e.call(t,r||"default");if("object"!=_typeof(i))return i;throw new TypeError("@@toPrimitive must return a primitive value.");}return ("string"===r?String:Number)(t);}




/* harmony default export */__webpack_exports__["default"]={
components:{
Sidebar:_Sidebar__WEBPACK_IMPORTED_MODULE_0__["default"],
TopNav:_TopNav__WEBPACK_IMPORTED_MODULE_1__["default"],
appFooter:_common_footer__WEBPACK_IMPORTED_MODULE_2__["default"]
},
data:function data(){
return {};
},
computed:_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_3__["mapGetters"])(["getSideBarToggleProperties"])),
methods:{}
};

/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true":(
/*!******************************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true ***!
  \******************************************************************************************************************************************************************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_loaders_templateLoaderJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_common_footerVueVueTypeTemplateId1dfb17ffScopedTrue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){
var _vm=this,
_c=_vm._self._c;
return _c("div",{
staticClass:"footer_wrap mt-1"
},[_c("div",{
staticClass:"flex-grow-1"
}),_vm._v(" "),_c("div",{
staticClass:"app-footer"
},[_c("div",{
staticClass:"row"
},[_c("div",{
staticClass:"col-md-12"
},[_c("p",{
staticClass:"text-center"
},[_c("strong",[_vm._v(_vm._s(_vm.currentUser.footer))])])])]),_vm._v(" "),_c("div",{
staticClass:"footer-bottom border-top pt-3 d-flex flex-column justify-content-center flex-sm-row align-items-center"
},[_c("div",{
staticClass:"d-flex align-items-center"
},[_c("img",{
staticClass:"logo",
attrs:{
src:"/images/"+_vm.currentUser.logo,
alt:"",
width:"60",
height:"60"
}
}),_vm._v(" "),_c("div",[_c("div",[_c("p",{
staticClass:"m-0"
},[_vm._v("All rights reserved © "+_vm._s(new Date().getFullYear())+" "+_vm._s(_vm.$t("developed_by"))+" "+_vm._s(_vm.currentUser.developed_by))])])]),_vm._v(" "),_c("span",{
staticClass:"flex-grow-1"
})])])])]);
};
var staticRenderFns=[];
render._withStripped=true;


/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true":(
/*!*************************************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true ***!
  \*************************************************************************************************************************************************************************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_loaders_templateLoaderJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_SidebarVueVueTypeTemplateId696fbebeScopedTrue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){
var _vm=this,
_c=_vm._self._c;
return _c("div",{
staticClass:"side-content-wrap",
on:{
mouseenter:function mouseenter($event){
_vm.isMenuOver=true;
},
mouseleave:function mouseleave($event){
_vm.isMenuOver=false;
},
touchstart:function touchstart($event){
_vm.isMenuOver=true;
}
}
},[_c("vue-perfect-scrollbar",{
ref:"myData",
staticClass:"sidebar-left rtl-ps-none ps scroll",
"class":{
open:_vm.getSideBarToggleProperties.isSideNavOpen
},
attrs:{
settings:{
suppressScrollX:true,
wheelPropagation:false
}
}
},[_c("div",[_c("ul",{
staticClass:"navigation-left"
},[_c("li",{
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="dashboard"
},
attrs:{
"data-item":"dashboard"
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("router-link",{
staticClass:"nav-item-hold",
attrs:{
tag:"a",
to:"/app/dashboard"
}
},[_c("i",{
staticClass:"nav-icon fi fi-rr-apps",
staticStyle:{
"line-height":"1"
}
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("dashboard")))])])],1),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("products_add")||_vm.currentUserPermissions.includes("products_view")||_vm.currentUserPermissions.includes("barcode_view")),
expression:"currentUserPermissions\n        && (currentUserPermissions.includes('products_add')\n        || currentUserPermissions.includes('products_view')\n        || currentUserPermissions.includes('barcode_view'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="products"
},
attrs:{
"data-item":"products",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Box-Open"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Products")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("expense_view"),
expression:"currentUserPermissions && currentUserPermissions.includes('expense_view')"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="expenses"
},
attrs:{
"data-item":"expenses",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Wallet-2"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Expenses")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("take_view")||_vm.currentUserPermissions.includes("take_add")||_vm.currentUserPermissions.includes("cash_additions_admin")),
expression:"currentUserPermissions && (currentUserPermissions.includes('take_view')\n          || currentUserPermissions.includes('take_add')\n          || currentUserPermissions.includes('cash_additions_admin'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="takes"
},
attrs:{
"data-item":"takes",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Coins-3"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Takes")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("cash_additions_admin"),
expression:"currentUserPermissions && currentUserPermissions.includes('cash_additions_admin')"
}],
staticClass:"nav-item",
"class":{
active:_vm.$route.path=="/app/cash-additions"
}
},[_c("router-link",{
staticClass:"nav-item-hold",
attrs:{
tag:"a",
to:"/app/cash-additions"
}
},[_c("i",{
staticClass:"nav-icon i-Money-2"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("new_ui_0a827b887e")))])])],1),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.canManageCashierDiscrepancies,
expression:"canManageCashierDiscrepancies"
}],
staticClass:"nav-item",
"class":{
active:_vm.$route.path=="/app/cashier-discrepancies"
}
},[_c("router-link",{
staticClass:"nav-item-hold",
attrs:{
tag:"a",
to:"/app/cashier-discrepancies"
}
},[_c("i",{
staticClass:"nav-icon i-Danger"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("new_ui_5eac527908")))])])],1),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.canManageEmployeeWages,
expression:"canManageEmployeeWages"
}],
staticClass:"nav-item",
"class":{
active:_vm.$route.path=="/app/employee-wages"
}
},[_c("router-link",{
staticClass:"nav-item-hold",
attrs:{
tag:"a",
to:"/app/employee-wages"
}
},[_c("i",{
staticClass:"nav-icon i-Money-Bag"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("new_ui_b2cb1e2f59")))])])],1),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Quotations_view")||_vm.currentUserPermissions.includes("Quotations_add")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Quotations_view')\n                  || currentUserPermissions.includes('Quotations_add'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="quotations"
},
attrs:{
"data-item":"quotations",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Tag-5"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Quotations")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Purchases_view")||_vm.currentUserPermissions.includes("Purchases_add")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Purchases_view')\n                    || currentUserPermissions.includes('Purchases_add'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="purchases"
},
attrs:{
"data-item":"purchases",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Full-Cart"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Purchases")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("turkey_shipments_admin")||_vm.currentUserPermissions.includes("china_containers_admin")||_vm.currentUserPermissions.includes("jordan_shipments_admin")),
expression:"currentUserPermissions && (currentUserPermissions.includes('turkey_shipments_admin')\n                    || currentUserPermissions.includes('china_containers_admin')\n                    || currentUserPermissions.includes('jordan_shipments_admin'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="shipping"
},
attrs:{
"data-item":"shipping",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Truck"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("new_ui_ba880ada43")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("mobile_control_admin"),
expression:"currentUserPermissions && currentUserPermissions.includes('mobile_control_admin')"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="mobile-control"
},
attrs:{
"data-item":"mobile-control"
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("router-link",{
staticClass:"nav-item-hold",
attrs:{
tag:"a",
to:"/app/mobile-control"
}
},[_c("i",{
staticClass:"nav-icon i-Smartphone-4"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("new_ui_d9c1ece0e5")))])])],1),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Sales_view")||_vm.currentUserPermissions.includes("Sales_add")||_vm.currentUserPermissions.includes("employee_purchases_view")||_vm.currentUserPermissions.includes("reservation_deposits_admin")||_vm.currentUserPermissions.includes("reservations_admin")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Sales_view')\n                    || currentUserPermissions.includes('Sales_add')\n                    || currentUserPermissions.includes('employee_purchases_view')\n                    || currentUserPermissions.includes('reservation_deposits_admin')\n                    || currentUserPermissions.includes('reservations_admin'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="sales"
},
attrs:{
"data-item":"sales",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Full-Bag"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Sales")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Sale_Returns_view")||_vm.currentUserPermissions.includes("Sale_Returns_add")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Sale_Returns_view')\n                    || currentUserPermissions.includes('Sale_Returns_add'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="sale_return"
},
attrs:{
"data-item":"sale_return",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Right-4"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("SalesReturn")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Purchase_Returns_view")||_vm.currentUserPermissions.includes("Purchase_Returns_add")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Purchase_Returns_view')\n                    || currentUserPermissions.includes('Purchase_Returns_add'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="purchase_return"
},
attrs:{
"data-item":"purchase_return",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Left-4"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("PurchasesReturn")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Customers_view")||_vm.currentUserPermissions.includes("Suppliers_view")||_vm.currentUserPermissions.includes("users_view")),
expression:"currentUserPermissions && (currentUserPermissions.includes('Customers_view')\n                    ||currentUserPermissions.includes('Suppliers_view')\n                    ||currentUserPermissions.includes('users_view'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="People"
},
attrs:{
"data-item":"People",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-MaleFemale"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("People")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("setting_system")||_vm.currentUserPermissions.includes("warehouse")||_vm.currentUserPermissions.includes("brand")||_vm.currentUserPermissions.includes("backup")||_vm.currentUserPermissions.includes("unit")||_vm.currentUserPermissions.includes("currency")||_vm.currentUserPermissions.includes("category")||_vm.currentUserPermissions.includes("permissions_view")),
expression:"currentUserPermissions && (currentUserPermissions.includes('setting_system')\n                    || currentUserPermissions.includes('warehouse') || currentUserPermissions.includes('brand')\n                    || currentUserPermissions.includes('backup')    || currentUserPermissions.includes('unit')\n                    || currentUserPermissions.includes('currency')  || currentUserPermissions.includes('category')\n                    || currentUserPermissions.includes('permissions_view'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="settings"
},
attrs:{
"data-item":"settings",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Gears"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Settings")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})]),_vm._v(" "),_c("li",{
directives:[{
name:"show",
rawName:"v-show",
value:_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Reports_payments_Sales")||_vm.currentUserPermissions.includes("Reports_payments_Purchases")||_vm.currentUserPermissions.includes("Reports_payments_Sale_Returns")||_vm.currentUserPermissions.includes("Reports_payments_purchase_Return")||_vm.currentUserPermissions.includes("Warehouse_report")||_vm.currentUserPermissions.includes("Reports_profit")||_vm.currentUserPermissions.includes("Reports_purchase")||_vm.currentUserPermissions.includes("Reports_quantity_alerts")||_vm.currentUserPermissions.includes("Reports_sales")||_vm.currentUserPermissions.includes("employee_purchases_report")||_vm.currentUserPermissions.includes("Reports_suppliers")||_vm.currentUserPermissions.includes("Reports_customers")||_vm.currentUserPermissions.includes("Item_report")),
expression:"currentUserPermissions &&\n                 (currentUserPermissions.includes('Reports_payments_Sales')\n                 || currentUserPermissions.includes('Reports_payments_Purchases')\n                 || currentUserPermissions.includes('Reports_payments_Sale_Returns')\n                 || currentUserPermissions.includes('Reports_payments_purchase_Return')\n                 || currentUserPermissions.includes('Warehouse_report')\n                 || currentUserPermissions.includes('Reports_profit')\n                 || currentUserPermissions.includes('Reports_purchase')\n                 || currentUserPermissions.includes('Reports_quantity_alerts')\n                 || currentUserPermissions.includes('Reports_sales')\n                 || currentUserPermissions.includes('employee_purchases_report')\n                 || currentUserPermissions.includes('Reports_suppliers')\n                 || currentUserPermissions.includes('Reports_customers')\n                 || currentUserPermissions.includes('Item_report'))"
}],
staticClass:"nav-item",
"class":{
active:_vm.selectedParentMenu=="reports"
},
attrs:{
"data-item":"reports",
"data-submenu":true
},
on:{
mouseenter:_vm.toggleSubMenu
}
},[_c("a",{
staticClass:"nav-item-hold",
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Bar-Chart5"
}),_vm._v(" "),_c("span",{
staticClass:"nav-text"
},[_vm._v(_vm._s(_vm.$t("Reports")))])]),_vm._v(" "),_c("div",{
staticClass:"triangle"
})])])])]),_vm._v(" "),_c("vue-perfect-scrollbar",{
staticClass:"sidebar-left-secondary ps rtl-ps-none",
"class":{
open:_vm.getSideBarToggleProperties.isSecondarySideNavOpen
},
attrs:{
settings:{
suppressScrollX:true,
wheelPropagation:false
}
}
},[_c("div",{
ref:"sidebarChild"
},[_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="products"
},
attrs:{
"data-parent":"products"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("products_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/products/store"
}
},[_c("i",{
staticClass:"nav-icon i-Empty-Box"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddProduct")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("products_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/products/list"
}
},[_c("i",{
staticClass:"nav-icon i-Box-Full"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("productsList")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("barcode_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/products/barcode"
}
},[_c("i",{
staticClass:"nav-icon i-Bar-Code"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Printbarcode")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="adjustments"
},
attrs:{
"data-parent":"adjustments"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("adjustment_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/adjustments/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-File"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("CreateAdjustment")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("adjustment_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/adjustments/list"
}
},[_c("i",{
staticClass:"nav-icon i-Files"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListAdjustments")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="transfers"
},
attrs:{
"data-parent":"transfers"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("transfer_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/transfers/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-File"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("CreateTransfer")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("transfer_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/transfers/list"
}
},[_c("i",{
staticClass:"nav-icon i-Files"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListTransfers")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="expenses"
},
attrs:{
"data-parent":"expenses"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("expense_view")&&_vm.currentUserPermissions.includes("expense_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/expenses/store"
}
},[_c("i",{
staticClass:"nav-icon i-Wallet"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Create_Expense")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("expense_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/expenses/list"
}
},[_c("i",{
staticClass:"nav-icon i-Money-2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListExpenses")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("financial_categories_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/expenses/category"
}
},[_c("i",{
staticClass:"nav-icon i-Coin"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Expense_Category")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="takes"
},
attrs:{
"data-parent":"takes"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("take_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/takes/store"
}
},[_c("i",{
staticClass:"nav-icon i-Coins-2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Create_Take")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("take_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/takes/list"
}
},[_c("i",{
staticClass:"nav-icon i-Coins-3"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListTakes")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("financial_categories_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/takes/categories"
}
},[_c("i",{
staticClass:"nav-icon i-Coin"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Take_Categories")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="quotations"
},
attrs:{
"data-parent":"quotations"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Quotations_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/quotations/store"
}
},[_c("i",{
staticClass:"nav-icon i-Tag"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddQuote")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Quotations_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/quotations/list"
}
},[_c("i",{
staticClass:"nav-icon i-Tag-4"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListQuotations")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="purchases"
},
attrs:{
"data-parent":"purchases"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Purchases_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/purchases/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-Cart"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddPurchase")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Purchases_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/purchases/list"
}
},[_c("i",{
staticClass:"nav-icon i-Cart-Quantity"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListPurchases")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="sales"
},
attrs:{
"data-parent":"sales"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Sales_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-Bag"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddSale")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Sales_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/list"
}
},[_c("i",{
staticClass:"nav-icon i-Bag-Quantity"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListSales")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Sales_view")||_vm.currentUserPermissions.includes("reservations_admin"))?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/reservations"
}
},[_c("i",{
staticClass:"nav-icon i-Tag"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_fdf32a6cda")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("reservation_deposits_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/reservation-deposits"
}
},[_c("i",{
staticClass:"nav-icon i-Cash-register2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_faebe31a7d")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("employee_purchases_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/employee-purchases"
}
},[_c("i",{
staticClass:"nav-icon i-Receipt-4"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_3211f70200")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="sale_return"
},
attrs:{
"data-parent":"sale_return"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Sale_Returns_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sale_return/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-File"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddReturn")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Sale_Returns_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sale_return/list"
}
},[_c("i",{
staticClass:"nav-icon i-Files"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListReturns")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="purchase_return"
},
attrs:{
"data-parent":"purchase_return"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Purchase_Returns_add")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/purchase_return/store"
}
},[_c("i",{
staticClass:"nav-icon i-Add-File"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("AddReturn")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Purchase_Returns_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/purchase_return/list"
}
},[_c("i",{
staticClass:"nav-icon i-Files"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ListReturns")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="shipping"
},
attrs:{
"data-parent":"shipping"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("turkey_shipments_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/shipping/turkey"
}
},[_c("i",{
staticClass:"nav-icon i-Ship"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_dfac1e74d2")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("china_containers_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/shipping/china"
}
},[_c("i",{
staticClass:"nav-icon i-Ship-2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_b1664a7c4a")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("jordan_shipments_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/shipping/jordan"
}
},[_c("i",{
staticClass:"nav-icon i-Map-Marker"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_bdd0aaf649")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="People"
},
attrs:{
"data-parent":"People"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Customers_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/People/Customers"
}
},[_c("i",{
staticClass:"nav-icon i-Business-ManWoman"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Customers")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Customers_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/People/CustomerPoints"
}
},[_c("i",{
staticClass:"nav-icon i-Coins"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_21b46116fd")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("reservation_deposits_admin")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/sales/reservation-deposits"
}
},[_c("i",{
staticClass:"nav-icon i-Cash-register2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_faebe31a7d")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Suppliers_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/People/Suppliers"
}
},[_c("i",{
staticClass:"nav-icon i-Network"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Suppliers")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("users_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/People/Users"
}
},[_c("i",{
staticClass:"nav-icon i-ID-3"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Users")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("users_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/People/OnlineEmployees"
}
},[_c("i",{
staticClass:"nav-icon i-Headset"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_23745a9133")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="settings"
},
attrs:{
"data-parent":"settings"
}
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("setting_system")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/System_settings"
}
},[_c("i",{
staticClass:"nav-icon i-Data-Settings"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SystemSettings")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("permissions_view")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/permissions"
}
},[_c("i",{
staticClass:"nav-icon i-Key-2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("GroupPermissions")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("warehouse")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Warehouses"
}
},[_c("i",{
staticClass:"nav-icon i-Warehouse"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Warehouses")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("category")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Categories"
}
},[_c("i",{
staticClass:"nav-icon i-Folder-Archive"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Categories")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("category")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/SubCategories"
}
},[_c("i",{
staticClass:"nav-icon i-Folder-Organizing"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SubCategories")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("category")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/SubSubCategories"
}
},[_c("i",{
staticClass:"nav-icon i-Box-withFolders"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SubSubCategories")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("brand")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Brands"
}
},[_c("i",{
staticClass:"nav-icon i-Pantone"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Brand")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("currency")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Currencies"
}
},[_c("i",{
staticClass:"nav-icon i-Dollar-Sign"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Currencies")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("unit")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Units"
}
},[_c("i",{
staticClass:"nav-icon i-Scale"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Units")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("backup")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/settings/Backup"
}
},[_c("i",{
staticClass:"nav-icon i-Data-Backup"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Backup")))])])],1):_vm._e()]),_vm._v(" "),_c("ul",{
staticClass:"childNav d-none",
"class":{
"d-block":_vm.selectedParentMenu=="reports"
},
attrs:{
"data-parent":"reports"
}
},[_vm.currentUserPermissions&&(_vm.currentUserPermissions.includes("Reports_payments_Purchases")||_vm.currentUserPermissions.includes("Reports_payments_Sales")||_vm.currentUserPermissions.includes("Reports_payments_Sale_Returns")||_vm.currentUserPermissions.includes("Reports_payments_purchase_Return"))?_c("li",{
staticClass:"nav-item dropdown-sidemenu",
on:{
click:function click($event){
$event.preventDefault();
return _vm.toggleSidebarDropdwon($event);
}
}
},[_c("a",{
attrs:{
href:"#"
}
},[_c("i",{
staticClass:"nav-icon i-Credit-Card"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Payments")))]),_vm._v(" "),_c("i",{
staticClass:"dd-arrow i-Arrow-Down"
})]),_vm._v(" "),_c("ul",{
staticClass:"submenu"
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_payments_Purchases")?_c("li",[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/payments_purchase"
}
},[_c("i",{
staticClass:"nav-icon i-ID-Card"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Purchases")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_payments_Sales")?_c("li",[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/payments_sale"
}
},[_c("i",{
staticClass:"nav-icon i-ID-Card"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Sales")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_payments_Sale_Returns")?_c("li",[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/payments_sales_returns"
}
},[_c("i",{
staticClass:"nav-icon i-ID-Card"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SalesReturn")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_payments_purchase_Return")?_c("li",[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/payments_purchases_returns"
}
},[_c("i",{
staticClass:"nav-icon i-ID-Card"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("PurchasesReturn")))])])],1):_vm._e()])]):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_profit")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/profit_and_loss"
}
},[_c("i",{
staticClass:"nav-icon i-Safe-Box"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ProfitandLoss")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_quantity_alerts")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/quantity_alerts"
}
},[_c("i",{
staticClass:"nav-icon i-Alarm"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("ProductQuantityAlerts")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Warehouse_report")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/warehouse_report"
}
},[_c("i",{
staticClass:"nav-icon i-Pie-Chart3"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Warehouse_report")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Item_report")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/item_report"
}
},[_c("i",{
staticClass:"nav-icon i-Pie-Chart"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("Item_report")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_profit")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/income_list_report"
}
},[_c("i",{
staticClass:"nav-icon i-Line-Chart"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("income_list_report")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_sales")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/sales_report"
}
},[_c("i",{
staticClass:"nav-icon i-Line-Chart2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SalesReport")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_sales")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/cashiers_report"
}
},[_c("i",{
staticClass:"nav-icon i-Business-Mens"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_2d2a979820")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_online")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/online_cashiers_report"
}
},[_c("i",{
staticClass:"nav-icon i-Business-Mens"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_bfd60920ba")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_purchase")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/purchase_report"
}
},[_c("i",{
staticClass:"nav-icon i-Bar-Chart5"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("PurchasesReport")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("employee_purchases_report")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/employee-purchases"
}
},[_c("i",{
staticClass:"nav-icon i-Bar-Chart-2"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_8f9ce187e3")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_customers")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/customers_report"
}
},[_c("i",{
staticClass:"nav-icon i-Bar-Chart"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("CustomersReport")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_customers")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/customer_exchanges"
}
},[_c("i",{
staticClass:"nav-icon i-Repeat-3"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("new_ui_ae2e28a021")))])])],1):_vm._e(),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_suppliers")?_c("li",{
staticClass:"nav-item"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/providers_report"
}
},[_c("i",{
staticClass:"nav-icon i-Pie-Chart"
}),_vm._v(" "),_c("span",{
staticClass:"item-name"
},[_vm._v(_vm._s(_vm.$t("SuppliersReport")))])])],1):_vm._e()])])]),_vm._v(" "),_c("div",{
staticClass:"sidebar-overlay",
"class":{
open:_vm.getSideBarToggleProperties.isSecondarySideNavOpen
},
on:{
click:function click($event){
return _vm.removeOverlay();
}
}
})],1);
};
var staticRenderFns=[];
render._withStripped=true;


/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c":(
/*!************************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c ***!
  \************************************************************************************************************************************************************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_loaders_templateLoaderJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_TopNavVueVueTypeTemplateId7dfa9f1c(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){
var _vm=this,
_c=_vm._self._c;
return _c("div",{
staticClass:"main-header"
},[_c("div",{
staticClass:"logo"
},[_c("router-link",{
attrs:{
to:"/app/dashboard"
}
},[_c("img",{
attrs:{
src:"/images/logo.png",
alt:"Taj Mahal",
width:"84",
height:"60"
}
})])],1),_vm._v(" "),_c("div",{
staticClass:"menu-toggle",
on:{
click:_vm.sideBarToggle
}
},[_c("div"),_vm._v(" "),_c("div"),_vm._v(" "),_c("div")]),_vm._v(" "),_c("div",{
staticStyle:{
margin:"auto"
}
}),_vm._v(" "),_c("div",{
staticClass:"header-part-right"
},[_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Pos_view")?_c("router-link",{
staticClass:"header-icon mx-2",
staticStyle:{
width:"50px",
"font-size":"16px"
},
attrs:{
to:"/app/pos"
}
},[_c("span",{
staticClass:"ul-btn__text ml-1"
},[_vm._v("POS")])]):_vm._e(),_vm._v(" "),_c("i",{
staticClass:"i-Full-Screen header-icon d-none d-sm-inline-block mx-2",
on:{
click:_vm.handleFullScreen
}
}),_vm._v(" "),_c("div",{
staticClass:"dropdown"
},[_c("b-dropdown",{
staticClass:"m-md-2 d-none d-md-block",
attrs:{
id:"dropdown",
text:"Dropdown Button",
"toggle-class":"text-decoration-none",
"no-caret":"",
variant:"link"
}
},[_c("template",{
slot:"button-content"
},[_c("i",{
staticClass:"i-Globe header-icon",
attrs:{
role:"button",
id:"dropdownMenuButton",
"data-toggle":"dropdown",
"aria-haspopup":"true",
"aria-expanded":"false"
}
})]),_vm._v(" "),_c("vue-perfect-scrollbar",{
ref:"myData",
staticClass:"dropdown-menu-right rtl-ps-none notification-dropdown ps scroll",
attrs:{
settings:{
suppressScrollX:true,
wheelPropagation:false
}
}
},[_c("div",{
staticClass:"menu-icon-grid"
},[_c("a",{
on:{
click:function click($event){
return _vm.SetLocal("en");
}
}
},[_c("i",{
staticClass:"flag-icon flag-icon-us",
attrs:{
title:"en"
}
}),_vm._v(" English\n                        ")]),_vm._v(" "),_c("a",{
on:{
click:function click($event){
return _vm.SetLocal("ar");
}
}
},[_c("i",{
staticClass:"flag-icon flag-icon-sa",
attrs:{
title:"sa"
}
}),_vm._v(" "),_c("span",{
staticClass:"title-lang"
},[_vm._v("Arabic")])])])])],2)],1),_vm._v(" "),_c("div",{
staticClass:"dropdown"
},[_c("b-dropdown",{
staticClass:"m-md-2 badge-top-container d-none d-sm-inline-block",
attrs:{
id:"dropdown-1",
text:"Dropdown Button",
"toggle-class":"text-decoration-none",
"no-caret":"",
variant:"link"
}
},[_c("template",{
slot:"button-content"
},[_vm.notifs_alert>0?_c("span",{
staticClass:"badge badge-primary"
},[_vm._v("1")]):_vm._e(),_vm._v(" "),_c("i",{
staticClass:"i-Bell header-icon"
})]),_vm._v(" "),_c("vue-perfect-scrollbar",{
ref:"myData",
staticClass:"dropdown-menu-right rtl-ps-none notification-dropdown ps scroll",
"class":{
open:_vm.getSideBarToggleProperties.isSideNavOpen
},
attrs:{
settings:{
suppressScrollX:true,
wheelPropagation:false
}
}
},[_vm.notifs_alert>0?_c("div",{
staticClass:"dropdown-item d-flex"
},[_c("div",{
staticClass:"notification-icon"
},[_c("i",{
staticClass:"i-Bell text-primary mr-1"
})]),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("Reports_quantity_alerts")?_c("div",{
staticClass:"notification-details flex-grow-1"
},[_c("router-link",{
attrs:{
tag:"a",
to:"/app/reports/quantity_alerts"
}
},[_c("p",{
staticClass:"text-small text-muted m-0"
},[_vm._v("\n                                    "+_vm._s(_vm.notifs_alert)+" "+_vm._s(_vm.$t("ProductQuantityAlerts"))+"\n                                ")])])],1):_vm._e()]):_vm._e()])],2)],1),_vm._v(" "),_c("div",{
staticClass:"dropdown"
},[_c("b-dropdown",{
staticClass:"m-md-2 user col align-self-end d-md-block",
attrs:{
id:"dropdown-1",
text:"Dropdown Button",
"toggle-class":"text-decoration-none",
"no-caret":"",
variant:"link"
}
},[_c("template",{
slot:"button-content"
},[_c("img",{
attrs:{
src:_vm.currentUserAvatar,
id:"userDropdown",
alt:"Taj Mahal",
"data-toggle":"dropdown",
"aria-haspopup":"true",
"aria-expanded":"false"
},
on:{
error:_vm.useDefaultAvatar
}
})]),_vm._v(" "),_c("div",{
staticClass:"dropdown-menu-right",
attrs:{
"aria-labelledby":"userDropdown"
}
},[_c("div",{
staticClass:"dropdown-header"
},[_c("i",{
staticClass:"i-Lock-User mr-1"
}),_vm._v(" "),_c("span",[_vm._v(_vm._s(_vm.currentUser.username))])]),_vm._v(" "),_c("router-link",{
staticClass:"dropdown-item",
attrs:{
to:"/app/profile"
}
},[_vm._v(_vm._s(_vm.$t("profil")))]),_vm._v(" "),_vm.currentUserPermissions&&_vm.currentUserPermissions.includes("setting_system")?_c("router-link",{
staticClass:"dropdown-item",
attrs:{
to:"/app/settings/System_settings"
}
},[_vm._v(_vm._s(_vm.$t("Settings"))+"\n                    ")]):_vm._e(),_vm._v(" "),_c("a",{
staticClass:"dropdown-item",
attrs:{
href:"#"
},
on:{
click:function click($event){
$event.preventDefault();
return _vm.logoutUser.apply(null,arguments);
}
}
},[_vm._v(_vm._s(_vm.$t("logout")))])],1)],2)],1)],1)]);
};
var staticRenderFns=[];
render._withStripped=true;


/***/}),

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858":(
/*!***********************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib??ref--4-0!./node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!./node_modules/vue-loader/lib??vue-loader-options!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858 ***!
  \***********************************************************************************************************************************************************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _node_modules_babelLoader_lib_indexJs_node_modules_vueLoader_lib_loaders_templateLoaderJs_node_modules_vueLoader_lib_indexJs_resources_src_containers_layouts_largeSidebar_indexVueVueTypeTemplateId427f8858(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){
var _vm=this,
_c=_vm._self._c;
return _c("div",{
staticClass:"app-admin-wrap layout-sidebar-large clearfix"
},[_c("top-nav"),_vm._v(" "),_c("sidebar"),_vm._v(" "),_c("main",[_c("div",{
staticClass:"main-content-wrap d-flex flex-column flex-grow-1",
"class":{
"sidenav-open":_vm.getSideBarToggleProperties.isSideNavOpen
}
},[_c("transition",{
attrs:{
name:"page",
mode:"out-in"
}
},[_c("router-view")],1),_vm._v(" "),_c("div",{
staticClass:"flex-grow-1"
}),_vm._v(" "),_c("appFooter")],1)])],1);
};
var staticRenderFns=[];
render._withStripped=true;


/***/}),

/***/"./resources/src/containers/layouts/common/footer.vue":(
/*!************************************************************!*\
  !*** ./resources/src/containers/layouts/common/footer.vue ***!
  \************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_common_footerVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./footer.vue?vue&type=template&id=1dfb17ff&scoped=true */"./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true");
/* harmony import */var _footer_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./footer.vue?vue&type=script&lang=js */"./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
_footer_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
_footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__["render"],
_footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
"1dfb17ff",
null

);
component.options.__file="resources/src/containers/layouts/common/footer.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/}),

/***/"./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js":(
/*!************************************************************************************!*\
  !*** ./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js ***!
  \************************************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_common_footerVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_footer_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib??vue-loader-options!./footer.vue?vue&type=script&lang=js */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/common/footer.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_footer_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"];

/***/}),

/***/"./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true":(
/*!******************************************************************************************************!*\
  !*** ./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true ***!
  \******************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _resources_src_containers_layouts_common_footerVueVueTypeTemplateId1dfb17ffScopedTrue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!../../../../../node_modules/vue-loader/lib??vue-loader-options!./footer.vue?vue&type=template&id=1dfb17ff&scoped=true */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/common/footer.vue?vue&type=template&id=1dfb17ff&scoped=true");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_footer_vue_vue_type_template_id_1dfb17ff_scoped_true__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/Sidebar.vue":(
/*!*******************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/Sidebar.vue ***!
  \*******************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_SidebarVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./Sidebar.vue?vue&type=template&id=696fbebe&scoped=true */"./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true");
/* harmony import */var _Sidebar_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./Sidebar.vue?vue&type=script&lang=js */"./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
_Sidebar_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
_Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__["render"],
_Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
"696fbebe",
null

);
component.options.__file="resources/src/containers/layouts/largeSidebar/Sidebar.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js":(
/*!*******************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js ***!
  \*******************************************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_SidebarVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_Sidebar_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib??vue-loader-options!./Sidebar.vue?vue&type=script&lang=js */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_Sidebar_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"];

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true":(
/*!*************************************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true ***!
  \*************************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _resources_src_containers_layouts_largeSidebar_SidebarVueVueTypeTemplateId696fbebeScopedTrue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!../../../../../node_modules/vue-loader/lib??vue-loader-options!./Sidebar.vue?vue&type=template&id=696fbebe&scoped=true */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/Sidebar.vue?vue&type=template&id=696fbebe&scoped=true");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_Sidebar_vue_vue_type_template_id_696fbebe_scoped_true__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/TopNav.vue":(
/*!******************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/TopNav.vue ***!
  \******************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_TopNavVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./TopNav.vue?vue&type=template&id=7dfa9f1c */"./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c");
/* harmony import */var _TopNav_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./TopNav.vue?vue&type=script&lang=js */"./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
_TopNav_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
_TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__["render"],
_TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
null,
null

);
component.options.__file="resources/src/containers/layouts/largeSidebar/TopNav.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js":(
/*!******************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js ***!
  \******************************************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_TopNavVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_TopNav_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib??vue-loader-options!./TopNav.vue?vue&type=script&lang=js */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_TopNav_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"];

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c":(
/*!************************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c ***!
  \************************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _resources_src_containers_layouts_largeSidebar_TopNavVueVueTypeTemplateId7dfa9f1c(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!../../../../../node_modules/vue-loader/lib??vue-loader-options!./TopNav.vue?vue&type=template&id=7dfa9f1c */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/TopNav.vue?vue&type=template&id=7dfa9f1c");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_TopNav_vue_vue_type_template_id_7dfa9f1c__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/index.vue":(
/*!*****************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/index.vue ***!
  \*****************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_indexVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./index.vue?vue&type=template&id=427f8858 */"./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858");
/* harmony import */var _index_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./index.vue?vue&type=script&lang=js */"./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
_index_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
_index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__["render"],
_index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
null,
null

);
component.options.__file="resources/src/containers/layouts/largeSidebar/index.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js":(
/*!*****************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js ***!
  \*****************************************************************************************/
/*! exports provided: default */
/***/function _resources_src_containers_layouts_largeSidebar_indexVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_index_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib??vue-loader-options!./index.vue?vue&type=script&lang=js */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=script&lang=js");
/* empty/unused harmony star reexport *//* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_index_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"];

/***/}),

/***/"./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858":(
/*!***********************************************************************************************!*\
  !*** ./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858 ***!
  \***********************************************************************************************/
/*! exports provided: render, staticRenderFns */
/***/function _resources_src_containers_layouts_largeSidebar_indexVueVueTypeTemplateId427f8858(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ref--6!../../../../../node_modules/vue-loader/lib??vue-loader-options!./index.vue?vue&type=template&id=427f8858 */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/containers/layouts/largeSidebar/index.vue?vue&type=template&id=427f8858");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ref_6_node_modules_vue_loader_lib_index_js_vue_loader_options_index_vue_vue_type_template_id_427f8858__WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/}),

/***/"./resources/src/utils/index.js":(
/*!**************************************!*\
  !*** ./resources/src/utils/index.js ***!
  \**************************************/
/*! exports provided: default */
/***/function _resources_src_utils_indexJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
var toggleFullScreen=function toggleFullScreen(){
var doc=window.document;
var docEl=doc.documentElement;
var requestFullScreen=docEl.requestFullscreen||docEl.mozRequestFullScreen||docEl.webkitRequestFullScreen||docEl.msRequestFullscreen;
var cancelFullScreen=doc.exitFullscreen||doc.mozCancelFullScreen||doc.webkitExitFullscreen||doc.msExitFullscreen;
if(!doc.fullscreenElement&&!doc.mozFullScreenElement&&!doc.webkitFullscreenElement&&!doc.msFullscreenElement){
requestFullScreen.call(docEl);
}else {
cancelFullScreen.call(doc);
}
};
/* harmony default export */__webpack_exports__["default"]={
toggleFullScreen:toggleFullScreen
};

/***/})

}]);

}());
